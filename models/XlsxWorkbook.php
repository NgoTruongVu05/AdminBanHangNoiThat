<?php

class XlsxWorkbook
{
    private const MAIN_NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const RELATIONSHIP_NAMESPACE = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public static function create($path, array $headers, array $rows)
    {
        self::createWorkbook($path, [
            'PhieuNhap' => [
                'headers' => $headers,
                'rows' => $rows,
            ],
        ]);
    }

    public static function createWorkbook($path, array $sheets)
    {
        self::assertZipAvailable();
        if (!$sheets || count($sheets) > 20) {
            throw new InvalidArgumentException('Workbook phải có từ 1 đến 20 trang tính.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không thể tạo tệp Excel.');
        }

        try {
            $sheetDefinitions = [];
            $sheetFiles = [];
            $contentTypeOverrides = '';
            $relationshipEntries = '';
            $seenNames = [];

            foreach ($sheets as $index => $sheet) {
                $name = (string) $index;
                if (!preg_match('/^[^:\\\\\/?*\[\]]{1,31}$/u', $name) || isset($seenNames[$name])) {
                    throw new InvalidArgumentException('Tên trang tính Excel không hợp lệ hoặc bị trùng.');
                }
                if (!isset($sheet['headers'], $sheet['rows']) || !is_array($sheet['headers']) || !is_array($sheet['rows'])) {
                    throw new InvalidArgumentException('Cấu hình trang tính Excel không hợp lệ.');
                }
                $seenNames[$name] = true;

                $sheetNumber = count($sheetDefinitions) + 1;
                $sheetPath = 'xl/worksheets/sheet' . $sheetNumber . '.xml';
                $columnDefinitions = [];
                foreach (($sheet['widths'] ?? []) as $columnIndex => $width) {
                    if (!is_numeric($width) || (float) $width < 8 || (float) $width > 100) {
                        throw new InvalidArgumentException('Độ rộng cột Excel không hợp lệ.');
                    }
                    $columnNumber = $columnIndex + 1;
                    $columnDefinitions[] = '<col min="' . $columnNumber . '" max="' . $columnNumber
                        . '" width="' . self::xml($width) . '" customWidth="1"/>';
                }
                $columnsXml = $columnDefinitions ? '<cols>' . implode('', $columnDefinitions) . '</cols>' : '';
                $sheetRows = [];
                foreach (array_merge([$sheet['headers']], $sheet['rows']) as $rowIndex => $row) {
                    $cells = [];
                    foreach (array_values($row) as $columnIndex => $value) {
                        $reference = self::columnName($columnIndex + 1) . ($rowIndex + 1);
                        if (is_int($value) || (is_float($value) && is_finite($value))) {
                            $cells[] = '<c r="' . $reference . '" t="n"><v>' . self::xml($value) . '</v></c>';
                        } else {
                            $text = self::xml($value);
                            $cells[] = '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">'
                                . $text . '</t></is></c>';
                        }
                    }
                    $sheetRows[] = '<row r="' . ($rowIndex + 1) . '">' . implode('', $cells) . '</row>';
                }

                $relationshipId = 'rId' . $sheetNumber;
                $sheetDefinitions[] = '<sheet name="' . self::xml($name) . '" sheetId="' . $sheetNumber
                    . '" r:id="' . $relationshipId . '"/>';
                $relationshipEntries .= '<Relationship Id="' . $relationshipId
                    . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'
                    . $sheetNumber . '.xml"/>';
                $contentTypeOverrides .= '<Override PartName="/' . $sheetPath
                    . '" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $sheetFiles[$sheetPath] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<worksheet xmlns="' . self::MAIN_NAMESPACE . '">' . $columnsXml . '<sheetData>'
                    . implode('', $sheetRows)
                    . '</sheetData></worksheet>';
            }

            $files = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    . '<Default Extension="xml" ContentType="application/xml"/>'
                    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    . $contentTypeOverrides
                    . '</Types>',
                '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                    . '</Relationships>',
                'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<workbook xmlns="' . self::MAIN_NAMESPACE . '" xmlns:r="' . self::RELATIONSHIP_NAMESPACE . '">'
                    . '<sheets>' . implode('', $sheetDefinitions) . '</sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . $relationshipEntries
                    . '</Relationships>',
            ] + $sheetFiles;

            foreach ($files as $name => $contents) {
                if (!$zip->addFromString($name, $contents)) {
                    throw new RuntimeException('Không thể ghi dữ liệu Excel.');
                }
            }
        } catch (Throwable $error) {
            $zip->close();
            throw $error;
        }

        if (!$zip->close()) {
            throw new RuntimeException('Không thể hoàn tất tệp Excel.');
        }
    }

    public static function readFirstSheet($path)
    {
        $sheets = self::readWorkbook($path);
        return reset($sheets);
    }

    public static function readWorkbook($path)
    {
        self::assertZipAvailable();
        if (!class_exists('SimpleXMLElement')) {
            throw new RuntimeException('Máy chủ chưa bật tiện ích SimpleXML để đọc Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Tệp không phải Excel XLSX hợp lệ hoặc đã bị hỏng.');
        }

        try {
            if ($zip->numFiles > 1000) {
                throw new InvalidArgumentException('Tệp Excel có quá nhiều thành phần không hợp lệ.');
            }
            $sheetPaths = self::sheetPaths($zip);
            $sharedStrings = [];
            $sharedXml = self::readEntry($zip, 'xl/sharedStrings.xml', 10 * 1024 * 1024);
            if ($sharedXml !== false) {
                $shared = self::parseXml($sharedXml, 'Danh sách chuỗi Excel không hợp lệ.');
                $shared->registerXPathNamespace('x', self::MAIN_NAMESPACE);
                foreach ($shared->xpath('//x:si') ?: [] as $string) {
                    $sharedStrings[] = self::richText($string);
                }
            }

            $result = [];
            $totalSheetBytes = 0;
            foreach ($sheetPaths as $name => $sheetPath) {
                $sheetStat = $zip->statName($sheetPath);
                if ($sheetStat === false || $totalSheetBytes + (int) $sheetStat['size'] > 20 * 1024 * 1024) {
                    throw new InvalidArgumentException('Dữ liệu các trang tính Excel vượt quá giới hạn cho phép.');
                }
                $totalSheetBytes += (int) $sheetStat['size'];
                $sheetXml = self::readEntry($zip, $sheetPath, 20 * 1024 * 1024);
                if ($sheetXml === false) {
                    throw new InvalidArgumentException('Không tìm thấy trang tính trong tệp Excel.');
                }
                $result[$name] = self::readSheetRows($sheetXml, $sharedStrings);
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    public static function sendDownload($filename, array $headers, array $rows)
    {
        self::sendWorkbookDownload($filename, [
            'PhieuNhap' => ['headers' => $headers, 'rows' => $rows],
        ]);
    }

    public static function sendWorkbookDownload($filename, array $sheets)
    {
        if (headers_sent()) {
            throw new RuntimeException('Không thể tải Excel vì phản hồi đã bắt đầu.');
        }

        $path = tempnam(sys_get_temp_dir(), 'imports-');
        if ($path === false) {
            throw new RuntimeException('Không thể tạo tệp Excel tạm thời.');
        }

        try {
            self::createWorkbook($path, $sheets);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private static function assertZipAvailable()
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Máy chủ chưa bật tiện ích PHP ZIP. Hãy bật extension=zip trong php.ini.');
        }
    }

    private static function sheetPaths(ZipArchive $zip)
    {
        $workbookXml = self::readEntry($zip, 'xl/workbook.xml', 1024 * 1024);
        $relationshipsXml = self::readEntry($zip, 'xl/_rels/workbook.xml.rels', 1024 * 1024);
        if ($workbookXml === false || $relationshipsXml === false) {
            throw new InvalidArgumentException('Tệp Excel thiếu thông tin trang tính.');
        }

        $workbook = self::parseXml($workbookXml, 'Thông tin workbook Excel không hợp lệ.');
        $workbook->registerXPathNamespace('x', self::MAIN_NAMESPACE);
        $workbook->registerXPathNamespace('r', self::RELATIONSHIP_NAMESPACE);
        $sheets = $workbook->xpath('//x:sheets/x:sheet');
        if (!$sheets || count($sheets) > 20) {
            throw new InvalidArgumentException('Workbook Excel không có trang tính.');
        }

        $relationships = self::parseXml($relationshipsXml, 'Liên kết workbook Excel không hợp lệ.');
        $packageNamespace = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $relationships->registerXPathNamespace('p', $packageNamespace);
        $relationshipsById = [];
        foreach ($relationships->xpath('//p:Relationship') ?: [] as $relationship) {
            $relationshipsById[(string) $relationship['Id']] = (string) $relationship['Target'];
        }

        $paths = [];
        foreach ($sheets as $sheet) {
            $name = (string) $sheet['name'];
            $relationshipId = (string) $sheet->attributes(self::RELATIONSHIP_NAMESPACE)['id'];
            if ($name === '' || array_key_exists($name, $paths) || !isset($relationshipsById[$relationshipId])) {
                throw new InvalidArgumentException('Tên hoặc liên kết trang tính Excel không hợp lệ.');
            }
            $target = str_replace('\\', '/', $relationshipsById[$relationshipId]);
            $path = ltrim($target, '/');
            if (strpos($path, 'xl/') !== 0) {
                $path = 'xl/' . $path;
            }
            if (in_array('..', explode('/', $path), true) || $zip->locateName($path) === false) {
                throw new InvalidArgumentException('Đường dẫn trang tính trong workbook không hợp lệ.');
            }
            $paths[$name] = $path;
        }

        return $paths;
    }

    private static function readSheetRows($sheetXml, array $sharedStrings)
    {
        $sheet = self::parseXml($sheetXml, 'Dữ liệu trang tính Excel không hợp lệ.');
        $sheet->registerXPathNamespace('x', self::MAIN_NAMESPACE);
        $rowNodes = $sheet->xpath('//x:sheetData/x:row');
        if ($rowNodes === false || count($rowNodes) > 5001) {
            throw new InvalidArgumentException('Tệp Excel vượt quá giới hạn 5.000 dòng.');
        }

        $rows = [];
        foreach ($rowNodes as $rowNode) {
            $row = [];
            foreach ($rowNode->children(self::MAIN_NAMESPACE)->c as $cell) {
                if (isset($cell->f)) {
                    throw new InvalidArgumentException('Không hỗ trợ ô công thức trong tệp Excel.');
                }

                $attributes = $cell->attributes();
                $reference = (string) ($attributes['r'] ?? '');
                if (!preg_match('/^([A-Z]+)/', $reference, $match)) {
                    throw new InvalidArgumentException('Có ô Excel không xác định được vị trí.');
                }

                $column = self::columnIndex($match[1]);
                $type = (string) ($attributes['t'] ?? '');
                $value = '';
                if ($type === 'inlineStr') {
                    $value = self::richText($cell->is);
                } elseif (isset($cell->v)) {
                    $value = (string) $cell->v;
                    if ($type === 's') {
                        $sharedIndex = filter_var($value, FILTER_VALIDATE_INT);
                        if ($sharedIndex === false || !array_key_exists($sharedIndex, $sharedStrings)) {
                            throw new InvalidArgumentException('Tệp Excel chứa chỉ mục chuỗi không hợp lệ.');
                        }
                        $value = $sharedStrings[$sharedIndex];
                    }
                }
                $row[$column] = $value;
            }

            if ($row) {
                ksort($row);
                $lastColumn = max(array_keys($row));
                $rows[] = array_replace(array_fill(0, $lastColumn + 1, ''), $row);
            } else {
                $rows[] = [];
            }
        }

        return $rows;
    }

    private static function readEntry(ZipArchive $zip, $name, $maxBytes)
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            return false;
        }
        if ((int) $stat['size'] > $maxBytes) {
            throw new InvalidArgumentException('Tệp Excel chứa dữ liệu vượt quá giới hạn cho phép.');
        }
        return $zip->getFromName($name);
    }

    private static function parseXml($xml, $errorMessage)
    {
        $previousErrorMode = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);
        if ($document === false) {
            throw new InvalidArgumentException($errorMessage);
        }
        return $document;
    }

    private static function richText($node)
    {
        if (!$node) {
            return '';
        }
        $parts = [];
        foreach ($node->xpath('.//*[local-name()="t"]') ?: [] as $text) {
            $parts[] = (string) $text;
        }
        return implode('', $parts);
    }

    private static function columnName($number)
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }
        return $name;
    }

    private static function columnIndex($name)
    {
        $index = 0;
        foreach (str_split($name) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }
        return $index - 1;
    }

    private static function xml($value)
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
