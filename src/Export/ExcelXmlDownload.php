<?php

declare(strict_types=1);

namespace Erp\Export;

final class ExcelXmlDownload
{
    // XML Spreadsheet 2003 supports 65,536 rows including the header.
    public const MAX_DATA_ROWS = 65535;

    /**
     * @param list<string> $columns
     * @param list<list<string>> $rows
     */
    public static function send(
        string $filename,
        string $sheet,
        array $columns,
        array $rows,
        ?int $quantityColumn = null,
    ): string {
        if (count($rows) > self::MAX_DATA_ROWS) {
            if (!headers_sent()) {
                http_response_code(422);
            }
            return '无法导出：Excel XML 工作表最多支持 65,535 条数据。';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xml:space="preserve">' . "\n"
            . '<Worksheet ss:Name="' . self::escape($sheet) . '"><Table>' . "\n"
            . self::row($columns);

        foreach ($rows as $row) {
            $xml .= self::row($row, $quantityColumn);
        }
        $xml .= "</Table></Worksheet></Workbook>\n";

        if (!headers_sent()) {
            header('Content-Type: application/xml; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
        }
        return $xml;
    }

    /** @param list<string> $cells */
    private static function row(array $cells, ?int $quantityColumn = null): string
    {
        $xml = '<Row>';
        foreach ($cells as $index => $value) {
            // Excel stores only 15 significant decimal digits. Keep wider values as text.
            $number = $index === $quantityColumn
                && preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $value) === 1
                && strlen(ltrim(str_replace(['-', '.'], '', $value), '0')) <= 15;
            $type = $number ? 'Number' : 'String';
            $xml .= '<Cell><Data ss:Type="' . $type . '">' . self::escape($value) . '</Data></Cell>';
        }
        return $xml . "</Row>\n";
    }

    private static function escape(string $value): string
    {
        return str_replace(
            "\r",
            '&#13;',
            htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8'),
        );
    }
}
