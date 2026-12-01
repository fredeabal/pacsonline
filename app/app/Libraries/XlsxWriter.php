<?php

declare(strict_types=1);

namespace App\Libraries;

use RuntimeException;
use ZipArchive;

/**
 * Generador nativo de archivos Excel (.xlsx / OOXML) sin dependencias externas,
 * con diseño profesional estilo PACSLine (banner de título/subtítulo, encabezados azules,
 * filas cebreadas, bordes suaves, fila de totales destacada, ancho automático y ajuste de impresión).
 */
class XlsxWriter
{
    /**
     * @var list<array{
     *     name: string,
     *     title: string,
     *     subtitle: string,
     *     headers: list<string>,
     *     rows: list<list<mixed>>,
     *     types: list<string>,
     *     totals: list<mixed>|null
     * }>
     */
    private array $sheets = [];

    /**
     * Añade una hoja al libro Excel.
     *
     * Tipos soportados por columna en $types:
     * - 'string'   (texto alineado a la izquierda)
     * - 'center'   (texto centrado: fechas, modalidades, badges)
     * - 'int'      (entero centrado #,##0)
     * - 'bold_int' (entero destacado en negrita azul #,##0)
     * - 'currency' (decimal alineado a la derecha #,##0.00)
     *
     * @param list<string>      $headers
     * @param list<list<mixed>> $rows
     * @param list<string>      $types
     * @param list<mixed>|null  $totals
     */
    public function addSheet(
        string $name,
        array $headers,
        array $rows,
        array $types = [],
        ?array $totals = null,
        string $title = '',
        string $subtitle = ''
    ): self {
        $cleanName      = $this->sanitizeSheetName($name);
        $this->sheets[] = [
            'name'     => $cleanName,
            'title'    => $title !== '' ? $title : $cleanName,
            'subtitle' => $subtitle,
            'headers'  => $headers,
            'rows'     => $rows,
            'types'    => $types,
            'totals'   => $totals,
        ];

        return $this;
    }

    /**
     * Genera el archivo .xlsx en memoria y devuelve su contenido binario.
     */
    public function buildBinary(): string
    {
        if ($this->sheets === []) {
            $this->addSheet('Resumen', ['Sin datos'], []);
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP zip es necesaria para generar archivos Excel (.xlsx).');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'pacs_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('No se pudo inicializar el archivo .xlsx.');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        foreach ($this->sheets as $index => $sheet) {
            $sheetNum = $index + 1;
            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", $this->buildWorksheetXml($sheet));
        }

        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\[\]\:\*\?\/\\\\]/', ' ', $name) ?? $name;
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
        if ($clean === '') {
            $clean = 'Hoja';
        }

        $clean = mb_substr($clean, 0, 31, 'UTF-8');

        $existing = array_map(static fn (array $s): string => mb_strtolower($s['name'], 'UTF-8'), $this->sheets);
        $base     = $clean;
        $suffix   = 2;
        while (in_array(mb_strtolower($clean, 'UTF-8'), $existing, true)) {
            $tag   = ' ' . $suffix;
            $clean = mb_substr($base, 0, 31 - strlen($tag), 'UTF-8') . $tag;
            $suffix++;
        }

        return $clean;
    }

    private function buildContentTypesXml(): string
    {
        $sheetOverrides = '';
        foreach ($this->sheets as $index => $_sheet) {
            $n               = $index + 1;
            $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheetOverrides
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $sheetsXml = '';
        foreach ($this->sheets as $index => $sheet) {
            $n          = $index + 1;
            $sheetsXml .= '<sheet name="' . $this->xmlEscape($sheet['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        $rels = '';
        foreach ($this->sheets as $index => $_sheet) {
            $n     = $index + 1;
            $rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        }
        $styleId = count($this->sheets) + 1;
        $rels   .= '<Relationship Id="rId' . $styleId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    /**
     * Estilos (cellXfs):
     *  0: Texto normal (blanco)
     *  1: Encabezado de tabla (azul PACSLine #5D87FF, blanco negrita)
     *  2: Entero centrado (blanco)
     *  3: Moneda derecha (blanco)
     *  4: Totales texto (fondo #E8EEFF, negrita, borde sup. azul + inf. doble)
     *  5: Totales entero centrado (fondo #E8EEFF, negrita azul)
     *  6: Totales moneda derecha (fondo #E8EEFF, negrita)
     *  7: Banner título (14pt negrita oscuro, fondo #EEF2FF)
     *  8: Banner subtítulo (9.5pt gris pizarra, fondo #EEF2FF)
     *  9: Texto centrado (blanco)
     * 10: Entero destacado negrita azul centrado (blanco)
     * 11: Texto normal (zebra #F8FAFC)
     * 12: Texto centrado (zebra #F8FAFC)
     * 13: Entero centrado (zebra #F8FAFC)
     * 14: Entero destacado negrita azul centrado (zebra #F8FAFC)
     * 15: Moneda derecha (zebra #F8FAFC)
     */
    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            // 0: Normal
            . '<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            // 1: Header blanco negrita
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            // 2: Negrita oscuro (totales)
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            // 3: Título banner
            . '<font><b/><sz val="13"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
            // 4: Subtítulo banner
            . '<font><sz val="9.5"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            // 5: Destacado azul PACSLine negrita
            . '<font><b/><sz val="10"/><color rgb="FF3B5BDB"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="6">'
            // 0: none
            . '<fill><patternFill patternType="none"/></fill>'
            // 1: gray125 (requerido por Excel)
            . '<fill><patternFill patternType="gray125"/></fill>'
            // 2: Header azul PACSLine (#5D87FF)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF5D87FF"/><bgColor indexed="64"/></patternFill></fill>'
            // 3: Banner / Totales azul muy suave (#EEF2FF)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/><bgColor indexed="64"/></patternFill></fill>'
            // 4: Zebra gris muy suave (#F8FAFC)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            // 5: Blanco puro (#FFFFFF)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="5">'
            // 0: sin borde
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            // 1: celdas de datos (borde completo gris suave #E2E8F0)
            . '<border>'
            . '<left style="thin"><color rgb="FFE2E8F0"/></left>'
            . '<right style="thin"><color rgb="FFE2E8F0"/></right>'
            . '<top style="thin"><color rgb="FFE2E8F0"/></top>'
            . '<bottom style="thin"><color rgb="FFE2E8F0"/></bottom>'
            . '<diagonal/></border>'
            // 2: fila de totales
            . '<border>'
            . '<left style="thin"><color rgb="FFC7D2FE"/></left>'
            . '<right style="thin"><color rgb="FFC7D2FE"/></right>'
            . '<top style="medium"><color rgb="FF5D87FF"/></top>'
            . '<bottom style="double"><color rgb="FF5D87FF"/></bottom>'
            . '<diagonal/></border>'
            // 3: header
            . '<border>'
            . '<left style="thin"><color rgb="FF4B73E6"/></left>'
            . '<right style="thin"><color rgb="FF4B73E6"/></right>'
            . '<top style="thin"><color rgb="FF4B73E6"/></top>'
            . '<bottom style="medium"><color rgb="FF3B5BDB"/></bottom>'
            . '<diagonal/></border>'
            // 4: banner inferior
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFC7D2FE"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="16">'
            // 0: Texto izq blanco
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 1: Header azul
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: Entero centrado blanco
            . '<xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3: Moneda derecha blanco
            . '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 4: Totales texto izq
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 5: Totales entero centrado
            . '<xf numFmtId="164" fontId="5" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 6: Totales moneda derecha
            . '<xf numFmtId="165" fontId="2" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 7: Banner título
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 8: Banner subtítulo
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 9: Texto centrado blanco
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 10: Entero destacado azul negrita centrado blanco
            . '<xf numFmtId="164" fontId="5" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 11: Texto izq zebra
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 12: Texto centrado zebra
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 13: Entero centrado zebra
            . '<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 14: Entero destacado azul negrita centrado zebra
            . '<xf numFmtId="164" fontId="5" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 15: Moneda derecha zebra
            . '<xf numFmtId="165" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    /**
     * @param array{
     *     name: string,
     *     title: string,
     *     subtitle: string,
     *     headers: list<string>,
     *     rows: list<list<mixed>>,
     *     types: list<string>,
     *     totals: list<mixed>|null
     * } $sheet
     */
    private function buildWorksheetXml(array $sheet): string
    {
        $headers  = $sheet['headers'];
        $rows     = $sheet['rows'];
        $types    = $sheet['types'];
        $totals   = $sheet['totals'];
        $colCount = max(1, count($headers));
        $lastCol  = $this->colLetter($colCount - 1);

        $colWidths = [];
        foreach ($headers as $cIdx => $h) {
            $colWidths[$cIdx] = max(14, mb_strlen((string) $h, 'UTF-8') + 6);
        }

        foreach ($rows as $row) {
            foreach ($row as $cIdx => $val) {
                $len = mb_strlen((string) $val, 'UTF-8') + 5;
                if (! isset($colWidths[$cIdx]) || $len > $colWidths[$cIdx]) {
                    $colWidths[$cIdx] = min(50, max(14, $len));
                }
            }
        }

        if (is_array($totals)) {
            foreach ($totals as $cIdx => $val) {
                $len = mb_strlen((string) $val, 'UTF-8') + 5;
                if (! isset($colWidths[$cIdx]) || $len > $colWidths[$cIdx]) {
                    $colWidths[$cIdx] = min(50, max(14, $len));
                }
            }
        }

        $colsXml = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $n        = $i + 1;
            $w        = $colWidths[$i] ?? 18;
            $colsXml .= '<col min="' . $n . '" max="' . $n . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';

        // Fila 1: Título del reporte
        $sheetData .= '<row r="1" ht="28" customHeight="1">';
        $sheetData .= '<c r="A1" t="inlineStr" s="7"><is><t>' . $this->xmlEscape($sheet['title']) . '</t></is></c>';
        for ($cIdx = 1; $cIdx < $colCount; $cIdx++) {
            $sheetData .= '<c r="' . $this->colLetter($cIdx) . '1" s="7"/>';
        }
        $sheetData .= '</row>';

        // Fila 2: Subtítulo (período, ámbito, fecha generación)
        $sheetData .= '<row r="2" ht="20" customHeight="1">';
        $sheetData .= '<c r="A2" t="inlineStr" s="8"><is><t>' . $this->xmlEscape($sheet['subtitle']) . '</t></is></c>';
        for ($cIdx = 1; $cIdx < $colCount; $cIdx++) {
            $sheetData .= '<c r="' . $this->colLetter($cIdx) . '2" s="8"/>';
        }
        $sheetData .= '</row>';

        // Fila 3: Separador limpio
        $sheetData .= '<row r="3" ht="10" customHeight="1"/>';

        // Fila 4: Encabezados de tabla
        $headerRow  = 4;
        $sheetData .= '<row r="' . $headerRow . '" ht="26" customHeight="1">';
        foreach ($headers as $cIdx => $header) {
            $ref        = $this->colLetter($cIdx) . $headerRow;
            $sheetData .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $this->xmlEscape((string) $header) . '</t></is></c>';
        }
        $sheetData .= '</row>';

        // Filas de datos (con cebreado alterno)
        $rowNum = $headerRow + 1;
        foreach ($rows as $rIdx => $row) {
            $isZebra    = ($rIdx % 2) === 1;
            $sheetData .= '<row r="' . $rowNum . '" ht="22" customHeight="1">';
            for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
                $val        = $row[$cIdx] ?? '';
                $type       = $types[$cIdx] ?? 'string';
                $ref        = $this->colLetter($cIdx) . $rowNum;
                $sheetData .= $this->buildCellXml($ref, $val, $type, false, $isZebra);
            }
            $sheetData .= '</row>';
            $rowNum++;
        }

        // Fila de totales (opcional)
        if (is_array($totals) && $totals !== []) {
            $sheetData .= '<row r="' . $rowNum . '" ht="26" customHeight="1">';
            for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
                $val        = $totals[$cIdx] ?? '';
                $type       = $types[$cIdx] ?? 'string';
                $ref        = $this->colLetter($cIdx) . $rowNum;
                $sheetData .= $this->buildCellXml($ref, $val, $type, true, false);
            }
            $sheetData .= '</row>';
        }

        $sheetData .= '</sheetData>';

        $mergeXml = '';
        if ($colCount > 1) {
            $mergeXml = '<mergeCells count="2">'
                . '<mergeCell ref="A1:' . $lastCol . '1"/>'
                . '<mergeCell ref="A2:' . $lastCol . '2"/>'
                . '</mergeCells>';
        }

        $lastDataRow = max($headerRow, $headerRow + count($rows));
        $autoFilter  = '<autoFilter ref="A' . $headerRow . ':' . $lastCol . $lastDataRow . '"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="' . $headerRow . '" topLeftCell="A' . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . $colsXml
            . $sheetData
            . $mergeXml
            . $autoFilter
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function buildCellXml(string $ref, mixed $value, string $type, bool $isTotal, bool $isZebra): string
    {
        $isNumericType = in_array($type, ['int', 'bold_int', 'currency'], true);

        if ($isNumericType && is_numeric($value)) {
            if ($isTotal) {
                $style = $type === 'currency' ? 6 : 5;
            } elseif ($type === 'currency') {
                $style = $isZebra ? 15 : 3;
            } elseif ($type === 'bold_int') {
                $style = $isZebra ? 14 : 10;
            } else {
                $style = $isZebra ? 13 : 2;
            }

            $numStr = $type === 'currency'
                ? number_format((float) $value, 2, '.', '')
                : (string) (int) round((float) $value);

            return '<c r="' . $ref . '" s="' . $style . '"><v>' . $numStr . '</v></c>';
        }

        if ($isTotal) {
            $style = 4;
        } elseif ($type === 'center') {
            $style = $isZebra ? 12 : 9;
        } else {
            $style = $isZebra ? 11 : 0;
        }

        $strVal = (string) $value;
        // Neutralizar posible fórmula en hojas de cálculo (defense-in-depth contra CSV/Excel injection)
        if ($strVal !== '' && preg_match('/^[=+\-@\t\r]/', $strVal) === 1) {
            $strVal = "'" . $strVal;
        }

        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $this->xmlEscape($strVal) . '</t></is></c>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n      = $index;
        while ($n >= 0) {
            $letter = chr(($n % 26) + 65) . $letter;
            $n      = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    private function xmlEscape(string $value): string
    {
        // Eliminar caracteres de control inválidos en XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
