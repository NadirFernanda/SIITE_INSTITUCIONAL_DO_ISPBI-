const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { createWorker } = require('tesseract.js');
const { langPath } = require('@tesseract.js-data/por');

let worker;

function ghostscript(args) {
    const result = spawnSync('gs', ['-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', ...args], {
        timeout: 15000,
        maxBuffer: 256 * 1024,
        encoding: 'utf8',
    });
    if (result.error || result.status !== 0) {
        throw new Error('invalid-pdf');
    }
    return result.stdout;
}

function inkRatio(file) {
    const bytes = fs.readFileSync(file);
    let offset = 0;
    const token = () => {
        while (offset < bytes.length) {
            if (bytes[offset] === 35) {
                while (offset < bytes.length && bytes[offset] !== 10) offset++;
            } else if (bytes[offset] <= 32) {
                offset++;
            } else {
                break;
            }
        }
        const start = offset;
        while (offset < bytes.length && bytes[offset] > 32) offset++;
        return bytes.toString('ascii', start, offset);
    };
    const magic = token();
    const width = Number(token());
    const height = Number(token());
    const maximum = Number(token());
    if (magic !== 'P5' || !width || !height || maximum !== 255 || offset >= bytes.length) {
        throw new Error('invalid-render');
    }
    if (bytes[offset] === 13 && bytes[offset + 1] === 10) offset += 2;
    else offset++;
    if (bytes.length - offset < width * height) throw new Error('invalid-render');

    let dark = 0;
    let sampled = 0;
    for (let i = 0; i < width * height; i += 4) {
        if (bytes[offset + i] < 230) dark++;
        sampled++;
    }
    return dark / sampled;
}

async function inspect(document) {
    const temporary = fs.mkdtempSync(path.join(os.tmpdir(), 'isp-concurso-'));
    const pgm = path.join(temporary, 'page.pgm');
    const png = path.join(temporary, 'page.png');
    try {
        ghostscript(['-dFirstPage=1', '-dLastPage=1', '-sPAPERSIZE=a4', '-dFIXEDMEDIA', '-dPDFFitPage', '-r110', '-sDEVICE=pgmraw', `-sOutputFile=${pgm}`, document.path]);
        const ink_ratio = inkRatio(pgm);
        if (ink_ratio < 0.001) return { text: '', ink_ratio };

        let text = ghostscript(['-dFirstPage=1', '-dLastPage=2', '-sDEVICE=txtwrite', '-sOutputFile=-', document.path]);
        if (text.replace(/[^\p{L}\p{N}]/gu, '').length < 25) {
            ghostscript(['-dFirstPage=1', '-dLastPage=1', '-sPAPERSIZE=a4', '-dFIXEDMEDIA', '-dPDFFitPage', '-r160', '-sDEVICE=pnggray', `-sOutputFile=${png}`, document.path]);
            worker ??= await createWorker('por', 1, { langPath, cacheMethod: 'none' });
            const recognition = await worker.recognize(png);
            text = recognition.data.text;
        }
        return { text: text.slice(0, 12000), ink_ratio };
    } catch {
        return { text: '', ink_ratio: 0, error: 'invalid-pdf' };
    } finally {
        for (const file of [pgm, png]) {
            if (fs.existsSync(file)) fs.unlinkSync(file);
        }
        fs.rmdirSync(temporary);
    }
}

async function main() {
    const documents = JSON.parse(fs.readFileSync(0, 'utf8'));
    if (!Array.isArray(documents) || documents.length < 1 || documents.length > 12) {
        throw new Error('invalid-input');
    }
    const results = [];
    try {
        for (const document of documents) {
            if (!document || typeof document.path !== 'string') throw new Error('invalid-input');
            results.push(await inspect(document));
        }
    } finally {
        if (worker) await worker.terminate();
    }
    process.stdout.write(JSON.stringify(results));
}

main().catch(() => process.exit(1));
