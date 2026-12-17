"""Apply the admission-edition and result-approval corrections to the Word spec.

The DOCX package is copied entry by entry so unrelated formatting and assets stay intact.
"""

from html import escape, unescape
from pathlib import Path
from re import DOTALL, compile as regex
from sys import argv
from zipfile import ZipFile


if len(argv) != 3:
    raise SystemExit("Usage: python update_academic_specification.py SOURCE.docx TARGET.docx")

SOURCE = Path(argv[1]).resolve()
TARGET = Path(argv[2]).resolve()
PARAGRAPH = regex(r"<w:p(?:\s[^>]*)?>.*?</w:p>", DOTALL)
TEXT = regex(r"(<w:t(?:\s[^>]*)?>)(.*?)(</w:t>)", DOTALL)


def content(paragraph: str) -> str:
    return unescape("".join(match.group(2) for match in TEXT.finditer(paragraph)))


def new_text(paragraph: str, value: str) -> str:
    first = True

    def replace(match):
        nonlocal first
        result = match.group(1) + (escape(value, quote=False) if first else "") + match.group(3)
        first = False
        return result

    updated = TEXT.sub(replace, paragraph)
    if first:
        raise ValueError("Paragraph has no text run")
    return updated


replacements = {
    "Confere dados/documentos e assina ou rejeita.":
        "Confere os dados e aprova a candidatura por assinatura, ou rejeita.",
    "O DAAC recebe o processo, confere os dados e documentos e decide assinar ou rejeitar a candidatura.":
        "O DAAC recebe o processo, confere os dados e documentos e aprova a candidatura mediante assinatura, ou rejeita-a. Esta aprovação da candidatura ainda não é admissão no curso.",
    "Candidatura assinada ou rejeitada, com decisão registada.":
        "Candidatura aprovada pela assinatura do DAAC ou rejeitada, com decisão registada.",
    "RN-08 — Decisões distintas do DAAC: assinatura da candidatura, aprovação da primeira matrícula e aprovação da inscrição anual são decisões diferentes.":
        "RN-08 — Decisões distintas do DAAC: assinar aprova a candidatura após a conferência; não aprova a admissão nem a primeira matrícula. A aprovação da primeira matrícula e a da inscrição anual são decisões posteriores e independentes.",
    "O DAAC confere os dados/documentos e assina ou rejeita a candidatura.":
        "O DAAC confere os dados/documentos e aprova a candidatura por assinatura, ou rejeita-a. A assinatura não é decisão de admissão.",
    "Conferir/assinar candidatura": "Conferir e aprovar candidatura por assinatura",
    "Regra crítica: a assinatura da candidatura e a aprovação da primeira matrícula são duas decisões diferentes do DAAC. A primeira valida a candidatura; a segunda valida a primeira matrícula.":
        "Regra crítica: a assinatura aprova a candidatura após a conferência do DAAC, mas não significa admissão. A aprovação da primeira matrícula é uma segunda decisão do DAAC, posterior à publicação do resultado final e à confirmação do pagamento próprio.",
    "O candidato acede ao site institucional e preenche a ficha pública de candidatura.":
        "O candidato acede ao site institucional e preenche a ficha pública de candidatura. O sistema associa a candidatura à edição de admissão activa (por exemplo, 2026/2027).",
    "As notas resultantes da correcção são lançadas no sistema institucional por utilizador autorizado.":
        "As notas resultantes da correcção são lançadas no sistema institucional por utilizador autorizado. Quem obtém nota igual ou superior a 10 aprova na prova; a aprovação na prova, isoladamente, não garante admissão.",
    "O sistema calcula os resultados de admissão segundo as regras configuradas; os resultados são validados pelos responsáveis institucionais.":
        "O sistema calcula os resultados de admissão por edição, curso e período; a Administração ou a Presidência confere o cálculo e autoriza a publicação.",
    "Os resultados validados são publicados no site institucional.":
        "A Administração ou a Presidência publica os resultados finais no site institucional mediante acção explícita no sistema.",
    "Sistema / responsáveis institucionais": "Sistema (cálculo); Administração ou Presidência (validação)",
    "Sistema institucional / site": "Administração ou Presidência, pelo sistema/site",
    "RN-10 — Publicação de resultados: os resultados só são publicados depois de calculados e validados.":
        "RN-10 — Publicação de resultados: a Administração ou a Presidência confere os resultados calculados e autoriza a publicação; a assinatura da candidatura pelo DAAC não substitui esta decisão.",
    "Criar e gerir a candidatura no sistema institucional.":
        "Criar e gerir a candidatura no sistema institucional, associando-a obrigatoriamente a uma edição de admissão.",
    "Calcular resultados de admissão e suportar validação antes da publicação.":
        "Distinguir aprovação na prova (nota igual ou superior a 10) de admissão, calculada por edição, curso, período, vagas e nota de corte da lista aplicável; permitir à Administração ou à Presidência conferir o cálculo antes da publicação.",
    "Publicar no site os resultados validados.":
        "Permitir à Administração ou à Presidência publicar no site os resultados finais conferidos, por edição, curso e período.",
    "Os resultados são calculados, validados e publicados no site.":
        "O sistema distingue o aprovado na prova (nota igual ou superior a 10) do admitido (nota igual ou superior à nota de corte, dentro das vagas da lista aplicável). A Administração ou a Presidência confere e publica os resultados por edição, curso e período, sem misturar edições.",
    "Quais são as regras exactas de cálculo e validação dos resultados de admissão e quem os aprova antes da publicação?":
        "Quais são as regras exactas de cálculo e validação dos resultados de admissão pela Administração ou Presidência antes da publicação?",
    "Valida conforme regra": "—",
}

insertions = {
    "RN-17 — Auditoria: decisões, confirmações, alterações e mensagens devem guardar responsável, data/hora, referência e resultado.": [
        "RN-18 — Edição de admissão: candidatura, vagas, notas, cálculo e publicação pertencem à mesma edição; a unicidade por BI, curso e período aplica-se dentro dessa edição. Edições anteriores permanecem consultáveis.",
        "RN-19 — Aprovação na prova e admissão: nota igual ou superior a 10 significa aprovação na prova. Só há admissão quando a nota também atinge a nota de corte da lista aplicável, segundo vagas e regras de desempate. Um aprovado na prova pode não ser admitido.",
        "RN-20 — Vagas reservadas: as reservas de cada categoria fazem parte do total de vagas do curso e período; são subtraídas das vagas gerais antes do cálculo. Reservas não preenchidas regressam à lista geral. A soma dos admitidos respeita o total, salvo empates na nota de corte previstos na regra de admissão.",
    ],
    "Os resultados são calculados, validados e publicados no site.":
        "A distribuição das vagas reservadas não aumenta o total de vagas: por exemplo, 100 vagas com três reservas de 3 vagas deixam inicialmente 91 vagas gerais; reservas não usadas regressam à lista geral.",
    "A publicação dos resultados é automática após validação ou exige acção explícita de utilizador autorizado?":
        "A publicação exige acção explícita da Administração ou Presidência. Antes de migrar dados antigos, qual é a edição correcta de cada registo histórico?",
    "Garantir que «Candidatos admitidos» reutiliza os dados da candidatura.":
        "Identificar a edição de admissão em candidaturas, vagas, notas e resultados. Nas listas e operações, filtrar pela edição seleccionada; impedir que resultados de edições diferentes se misturem.",
    "Valida conforme regra":
        "Na linha anterior, o DAAC não valida os resultados finais: essa conferência e publicação cabem à Administração ou Presidência.",
}


with ZipFile(SOURCE) as source:
    xml = source.read("word/document.xml").decode("utf-8")
    found_replacements = set()
    found_insertions = set()

    def transform(match):
        paragraph = match.group(0)
        value = content(paragraph)
        result = paragraph
        if value in replacements:
            result = new_text(result, replacements[value])
            found_replacements.add(value)
        if value in insertions:
            values = insertions[value]
            for extra in values if isinstance(values, list) else [values]:
                result += "<w:p><w:r><w:t>" + escape(extra, quote=False) + "</w:t></w:r></w:p>"
            found_insertions.add(value)
        return result

    xml = PARAGRAPH.sub(transform, xml)
    missing = (set(replacements) - found_replacements) | (set(insertions) - found_insertions)
    if missing:
        raise RuntimeError(f"Word paragraphs not found: {sorted(missing)}")

    TARGET.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(TARGET, "w") as target:
        for info in source.infolist():
            data = xml.encode("utf-8") if info.filename == "word/document.xml" else source.read(info.filename)
            target.writestr(info, data)

print(TARGET)
