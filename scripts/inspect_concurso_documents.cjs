const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { createWorker } = require('tesseract.js');
const { langPath } = require('@tesseract.js-data/por');

let worker;

function ghostscript(args, timeout = 15000) {
    const result = spawnSync('gs', ['-q', '-dSAFER', '-dBATCH', '-dNOPAUSE', ...args], {
        timeout,
        maxBuffer: 256 * 1024,
        encoding: 'utf8',
    });
    if (result.error || result.status !== 0) {
        throw new Error('invalid-pdf');
    }
    return result;
}

function pageBoxes(file) {
    const output = ghostscript(['-sDEVICE=bbox', file], 30000).stderr;
    const boxes = output.split(/\r?\n/)
        .filter((line) => line.startsWith('%%HiResBoundingBox:'))
        .map((line) => line.slice('%%HiResBoundingBox:'.length).trim().split(/\s+/).map(Number));
    if (boxes.length === 0 || boxes.some((box) => box.length !== 4 || box.some((value) => !Number.isFinite(value)))) {
        throw new Error('invalid-pages');
    }
    return boxes;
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
    offset += bytes[offset] === 13 && bytes[offset + 1] === 10 ? 2 : 1;
    if (bytes.length - offset < width * height) throw new Error('invalid-render');

    let dark = 0;
    let sampled = 0;
    for (let y = Math.floor(height * 0.05); y < Math.ceil(height * 0.95); y += 2) {
        for (let x = Math.floor(width * 0.05); x < Math.ceil(width * 0.95); x += 2) {
            if (bytes[offset + y * width + x] < 230) dark++;
            sampled++;
        }
    }
    return dark / sampled;
}

async function inspect(document) {
    const temporary = fs.mkdtempSync(path.join(os.tmpdir(), 'isp-concurso-'));
    try {
        const boxes = pageBoxes(document.path);
        if (boxes.length > 100) return { text: '', blank_page: null, pages: boxes.length, ocr_used: false, confidence: 0, error: 'too-many-pages' };
        const blank = boxes.findIndex(([left, bottom, right, top]) => right - left < 0.5 || top - bottom < 0.5);
        if (blank >= 0) return { text: '', blank_page: blank + 1, pages: boxes.length, ocr_used: false, confidence: 0 };

        ghostscript(['-sPAPERSIZE=a4', '-dFIXEDMEDIA', '-dPDFFitPage', '-r50', '-sDEVICE=pgmraw', `-sOutputFile=${path.join(temporary, 'page-%04d.pgm')}`, document.path], 30000);
        const rendered = fs.readdirSync(temporary).filter((file) => /^page-\d+\.pgm$/.test(file)).sort();
        if (rendered.length !== boxes.length) throw new Error('invalid-pages');
        const sparse = rendered.findIndex((file) => inkRatio(path.join(temporary, file)) < 0.0007);
        if (sparse >= 0) return { text: '', blank_page: sparse + 1, pages: boxes.length, ocr_used: false, confidence: 0 };

        let text = ghostscript(['-dFirstPage=1', '-dLastPage=2', '-sDEVICE=txtwrite', '-sOutputFile=-', document.path]).stdout;
        let ocr_used = false;
        let confidence = 100;
        if (text.replace(/[^\p{L}\p{N}]/gu, '').length < 25) {
            ocr_used = true;
            worker ??= await createWorker('por', 1, { langPath, cacheMethod: 'none' });
            const pagesToRead = Math.min(document.identity ? 2 : 1, boxes.length);
            const recognized = [];
            const confidences = [];
            for (let page = 1; page <= pagesToRead; page++) {
                const png = path.join(temporary, `page-${page}.png`);
                ghostscript([`-dFirstPage=${page}`, `-dLastPage=${page}`, '-sPAPERSIZE=a4', '-dFIXEDMEDIA', '-dPDFFitPage', '-r160', '-sDEVICE=pnggray', `-sOutputFile=${png}`, document.path]);
                const recognition = await worker.recognize(png);
                recognized.push(recognition.data.text);
                confidences.push(recognition.data.confidence);
            }
            text = recognized.join('\n');
            confidence = Math.min(...confidences);
        }
        return { text: text.slice(0, 12000), blank_page: null, pages: boxes.length, ocr_used, confidence };
    } catch {
        return { text: '', blank_page: null, pages: 0, ocr_used: false, confidence: 0, error: 'invalid-pdf' };
    } finally {
        for (const file of fs.readdirSync(temporary)) fs.unlinkSync(path.join(temporary, file));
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
