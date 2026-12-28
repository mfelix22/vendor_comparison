<?php

namespace App\Services;

use App\Models\Costing;
use App\Models\CostingVehicle;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CostingExportService
{
    public const REGIONAL_THEME = [
        'JAWA' => [
            'main' => 'C5E0B4', // Soft Forest Mint Green
            'provinces' => [
                'DKI JAKARTA'                => 'E2EFDA', // Light Mint
                'JAWA BARAT'                 => 'D5E8D4', // Pale Celadon
                'JAWA TENGAH'                => 'E2F0CB', // Lime Pasture
                'JAWA TIMUR'                 => 'D0EAD4', // Pale Mint Sage
                'BANTEN'                     => 'CDECCD', // Light Meadow
                'DAERAH ISTIMEWA YOGYAKARTA' => 'E5EED0', // Light Tea Green
                'D.I. YOGYAKARTA'            => 'E5EED0', // Light Tea Green
            ],
        ],
        'BALI' => [
            'main' => 'F4B084', // Soft Coral Rose
            'provinces' => [
                'BALI' => 'FCE4D6', // Soft Coral
            ],
        ],
        'NUSA TENGGARA' => [
            'main' => 'F8CBAD', // Soft Warm Apricot
            'provinces' => [
                'NUSA TENGGARA BARAT' => 'FADBD8', // Pale Rose
                'NUSA TENGGARA TIMUR' => 'F8D7DA', // Pastel Salmon
            ],
        ],
        'BALI & NUSA TENGGARA' => [
            'main' => 'F4B084', // Soft Coral Rose
            'provinces' => [
                'BALI'                => 'FCE4D6', // Soft Coral
                'NUSA TENGGARA BARAT' => 'FADBD8', // Pale Rose
                'NUSA TENGGARA TIMUR' => 'F8D7DA', // Pastel Salmon
            ],
        ],
        'SUMATERA' => [
            'main' => 'F8CBAD', // Soft Amber Peach
            'provinces' => [
                'ACEH'             => 'FCE4D6', // Pale Peach
                'SUMATERA UTARA'   => 'FCE8D5', // Soft Apricot
                'SUMATERA BARAT'   => 'FBE5C8', // Warm Bisque
                'RIAU'             => 'FDEBD0', // Creamy Sand
                'KEPULAUAN RIAU'   => 'FCE1C9', // Light Coral Peach
                'JAMBI'            => 'F8E0C8', // Muted Apricot
                'SUMATERA SELATAN' => 'FADBD8', // Soft Blush Peach
                'BANGKA BELITUNG'  => 'FDEBD2', // Warm Gold Cream
                'BENGKULU'         => 'FBE8DA', // Light Bisque
                'LAMPUNG'          => 'F5D8C3', // Light Terracotta
            ],
        ],
        'SUMATRA' => [
            'main' => 'F8CBAD',
            'provinces' => [
                'ACEH'             => 'FCE4D6',
                'SUMATERA UTARA'   => 'FCE8D5',
                'SUMATERA BARAT'   => 'FBE5C8',
                'RIAU'             => 'FDEBD0',
                'KEPULAUAN RIAU'   => 'FCE1C9',
                'JAMBI'            => 'F8E0C8',
                'SUMATERA SELATAN' => 'FADBD8',
                'BANGKA BELITUNG'  => 'FDEBD2',
                'BENGKULU'         => 'FBE8DA',
                'LAMPUNG'          => 'F5D8C3',
            ],
        ],
        'KALIMANTAN' => [
            'main' => 'BDD7EE', // Soft Sky Blue
            'provinces' => [
                'KALIMANTAN BARAT'   => 'DDEBF7', // Light Ice Blue
                'KALIMANTAN TENGAH'  => 'D2E5F5', // Soft Sky
                'KALIMANTAN SELATAN' => 'E1EDF8', // Pale Azure
                'KALIMANTAN TIMUR'   => 'C9E0F2', // Powder Blue
                'KALIMANTAN UTARA'   => 'D6E8F7', // Breeze Blue
            ],
        ],
        'SULAWESI' => [
            'main' => 'CCC0DA', // Soft Lavender Violet
            'provinces' => [
                'SULAWESI UTARA'    => 'E6DFEC', // Pale Lavender
                'GORONTALO'         => 'E1D5EA', // Lilac Mist
                'SULAWESI TENGAH'   => 'EDE5F3', // Soft Violet
                'SULAWESI BARAT'    => 'DFD3EB', // Heather
                'SULAWESI SELATAN'  => 'E4DAEE', // Light Orchid
                'SULAWESI TENGGARA' => 'EBE2F5', // Pastel Lilac
            ],
        ],
        'PAPUA' => [
            'main' => 'A2D9CE', // Soft Seafoam Teal
            'provinces' => [
                'PAPUA'             => 'D4EFDF', // Soft Seafoam
                'PAPUA BARAT'       => 'E5F9E0', // Pale Sage Aqua
                'PAPUA BARAT DAYA'  => 'D0ECE7', // Light Aqua Breeze
                'PAPUA PEGUNUNGAN'  => 'E1F5FE', // Crisp Aqua
                'PAPUA SELATAN'     => 'E0F2F1', // Pale Teal
                'PAPUA TENGAH'      => 'DCECC9', // Pastel Aqua Grass
            ],
        ],
        'MALUKU' => [
            'main' => 'A2D9CE',
            'provinces' => [
                'MALUKU'            => 'D1F2EB', // Light Mint Aqua
                'MALUKU UTARA'      => 'E8F8F5', // Pale Aqua
            ],
        ],
        'PAPUA & MALUKU' => [
            'main' => 'A2D9CE', // Soft Seafoam Teal
            'provinces' => [
                'MALUKU'            => 'D1F2EB', // Light Mint Aqua
                'MALUKU UTARA'      => 'E8F8F5', // Pale Aqua
                'PAPUA'             => 'D4EFDF', // Soft Seafoam
                'PAPUA BARAT'       => 'E5F9E0', // Pale Sage Aqua
                'PAPUA BARAT DAYA'  => 'D0ECE7', // Light Aqua Breeze
                'PAPUA PEGUNUNGAN'  => 'E1F5FE', // Crisp Aqua
                'PAPUA SELATAN'     => 'E0F2F1', // Pale Teal
                'PAPUA TENGAH'      => 'DCECC9', // Pastel Aqua Grass
            ],
        ],
    ];

    public static function getPulauRgb(?string $pulau): string
    {
        $p = strtoupper(trim($pulau ?? ''));
        return self::REGIONAL_THEME[$p]['main'] ?? 'EFEFEF';
    }

    public static function getProvRgb(?string $pulau, ?string $provinsi): string
    {
        $p = strtoupper(trim($pulau ?? ''));
        $pr = strtoupper(trim($provinsi ?? ''));
        if (isset(self::REGIONAL_THEME[$p]['provinces'][$pr])) {
            return self::REGIONAL_THEME[$p]['provinces'][$pr];
        }
        foreach (self::REGIONAL_THEME as $islandData) {
            if (isset($islandData['provinces'][$pr])) {
                return $islandData['provinces'][$pr];
            }
        }
        return self::REGIONAL_THEME[$p]['main'] ?? 'F8F8F8';
    }
    public function export(Costing $costing): StreamedResponse
    {
        $costing->load(['vehicles.accessories']);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // Sheet 1: BU AB
        $sheetBuAb = $spreadsheet->getActiveSheet();
        $this->buildSheet($sheetBuAb, $costing, false);

        // Sheet 2: SMD
        $sheetSmd = $spreadsheet->createSheet();
        $this->buildSheet($sheetSmd, $costing, true);

        // Sheet 3: Alokasi Unit (Summary Qty per Provinsi & Lokasi)
        $sheetAlokasi = $spreadsheet->createSheet();
        $this->buildAlokasiSheet($sheetAlokasi, $costing);

        // Make BU AB the default active sheet
        $spreadsheet->setActiveSheetIndex(0);

        $fileName = 'Costing_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $costing->costing_number) . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build an individual sheet (BU AB or SMD).
     */
    private function buildSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, Costing $costing, bool $isSmd): void
    {
        // Auto-sort vehicles grouped by Vehicle Type (A-Z), then national geographic sequence per type
        $vehicles = CostingVehicle::sortVehicles($costing->vehicles);
        $sheet->setTitle($isSmd ? 'SMD' : 'BU AB');

        $thinBorder = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];

        // Gather unique accessory names in encounter order
        $accNames = [];
        foreach ($vehicles as $v) {
            foreach ($v->accessories as $a) {
                if (!in_array($a->accessory_name, $accNames, true)) {
                    $accNames[] = $a->accessory_name;
                }
            }
        }

        $numFormat = '_(* #,##0_);_(* (#,##0);_(* "-"??_);_(@_)';
        $colCount = count($vehicles);
        $lastColLetter = Coordinate::stringFromColumnIndex(max(2, 1 + $colCount));

        $getPulauRgb = fn($pulau) => self::getPulauRgb($pulau);
        $getProvRgb = fn($pulau, $provinsi) => self::getProvRgb($pulau, $provinsi);

        // Row 1: Customer Name (Merged Across Full Table Width)
        $sheet->setCellValue('A1', $costing->customer_name);
        if ($colCount > 0) {
            $sheet->mergeCells("A1:{$lastColLetter}1");
        }
        $sheet->getStyle('A1')->getFont()->setName('Calibri')->setBold(true)->setSize(11);

        // Row 2: SMD, Masa Sewa, Delivery Date (Merged Across Full Table Width)
        $metaParts = [];
        if (!empty($costing->smd)) {
            $metaParts[] = 'SMD: ' . $costing->smd;
        }
        if (!empty($costing->masa_sewa)) {
            $metaParts[] = 'Masa Sewa: ' . $costing->masa_sewa;
        }
        if (!empty($costing->request_delivery_date)) {
            $metaParts[] = 'Delivery: ' . $costing->request_delivery_date->format('d/m/Y');
        }
        if (!empty($metaParts)) {
            $sheet->setCellValue('A2', implode(' | ', $metaParts));
            if ($colCount > 0) {
                $sheet->mergeCells("A2:{$lastColLetter}2");
            }
            $sheet->getStyle('A2')->getFont()->setName('Calibri')->setItalic(true)->setSize(10)->getColor()->setRGB('555555');
        }

        // Row 3: PULAU (Color-Coded by Regional Island Family)
        $sheet->setCellValue('A3', 'PULAU');
        $sheet->getStyle('A3')->getFont()->setName('Calibri')->setBold(true)->setSize(11);
        $sheet->getStyle('A3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A3:{$lastColLetter}3")->applyFromArray($thinBorder);

        $pulauGroups = [];
        $currPulau = null;
        $startColP = null;
        foreach ($vehicles as $idx => $v) {
            $cNum = $idx + 2;
            $val = strtoupper(trim($v->getDisplayPulau() ?: ($v->pulau ?: '')));
            if ($val === $currPulau) {
                // extend group
            } else {
                if ($currPulau !== null) {
                    $pulauGroups[] = ['val' => $currPulau, 'start' => $startColP, 'end' => $cNum - 1];
                }
                $currPulau = $val;
                $startColP = $cNum;
            }
        }
        if ($currPulau !== null) {
            $pulauGroups[] = ['val' => $currPulau, 'start' => $startColP, 'end' => count($vehicles) + 1];
        }

        foreach ($pulauGroups as $grp) {
            $sLet = Coordinate::stringFromColumnIndex($grp['start']);
            $eLet = Coordinate::stringFromColumnIndex($grp['end']);
            if ($grp['start'] < $grp['end']) {
                $sheet->mergeCells("{$sLet}3:{$eLet}3");
            }
            $pRgb = $getPulauRgb($grp['val']);

            $sheet->setCellValue("{$sLet}3", $grp['val']);
            $sheet->getStyle("{$sLet}3:{$eLet}3")->getFont()->setName('Calibri')->setBold(true)->setSize(11);
            $sheet->getStyle("{$sLet}3:{$eLet}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($pRgb);
            $sheet->getStyle("{$sLet}3:{$eLet}3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Row 4: PROVINSI (Coordinating Lighter Pastel of Island)
        $sheet->setCellValue('A4', 'PROVINSI');
        $sheet->getStyle('A4')->getFont()->setName('Calibri')->setBold(true)->setSize(11);
        $sheet->getStyle('A4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
        $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A4:{$lastColLetter}4")->applyFromArray($thinBorder);

        $provGroups = [];
        $currProv = null;
        $currProvPulau = null;
        $startColPr = null;
        foreach ($vehicles as $idx => $v) {
            $cNum = $idx + 2;
            $val = strtoupper(trim($v->provinsi ?: ''));
            $pVal = strtoupper(trim($v->getDisplayPulau() ?: ($v->pulau ?: '')));
            if ($val === $currProv) {
                // extend group
            } else {
                if ($currProv !== null) {
                    $provGroups[] = ['val' => $currProv, 'pulau' => $currProvPulau, 'start' => $startColPr, 'end' => $cNum - 1];
                }
                $currProv = $val;
                $currProvPulau = $pVal;
                $startColPr = $cNum;
            }
        }
        if ($currProv !== null) {
            $provGroups[] = ['val' => $currProv, 'pulau' => $currProvPulau, 'start' => $startColPr, 'end' => count($vehicles) + 1];
        }

        foreach ($provGroups as $grp) {
            $sLet = Coordinate::stringFromColumnIndex($grp['start']);
            $eLet = Coordinate::stringFromColumnIndex($grp['end']);
            if ($grp['start'] < $grp['end']) {
                $sheet->mergeCells("{$sLet}4:{$eLet}4");
            }
            $prRgb = $getProvRgb($grp['pulau'] ?? '', $grp['val'] ?? '');

            $sheet->setCellValue("{$sLet}4", $grp['val']);
            $sheet->getStyle("{$sLet}4:{$eLet}4")->getFont()->setName('Calibri')->setBold(true)->setSize(11);
            $sheet->getStyle("{$sLet}4:{$eLet}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($prRgb);
            $sheet->getStyle("{$sLet}4:{$eLet}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Row 5: Brand
        $sheet->setCellValue('A5', 'Brand :');
        $sheet->getStyle("A5:{$lastColLetter}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->getStyle("A5:{$lastColLetter}5")->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A5")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A5:{$lastColLetter}5")->applyFromArray($thinBorder);

        // Row 6: Type Kendaraan
        $sheet->setCellValue('A6', 'Type Kendaraan :');
        $sheet->getStyle("A6:{$lastColLetter}6")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->getStyle("A6:{$lastColLetter}6")->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A6")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A6:{$lastColLetter}6")->getAlignment()->setWrapText(true);
        $sheet->getStyle("A6:{$lastColLetter}6")->applyFromArray($thinBorder);

        // Adjust row 6 height dynamically based on longest vehicle name
        $maxVehicleTypeLen = 0;
        foreach ($vehicles as $v) {
            $maxVehicleTypeLen = max($maxVehicleTypeLen, mb_strlen($v->vehicle_type ?? ''));
        }
        $sheet->getRowDimension(6)->setRowHeight($maxVehicleTypeLen > 24 ? 36 : 28);

        // Row 7: NIK
        $sheet->setCellValue('A7', 'NIK :');
        $sheet->getStyle("A7:{$lastColLetter}7")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->getStyle("A7:{$lastColLetter}7")->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A7")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A7:{$lastColLetter}7")->applyFromArray($thinBorder);

        // Row 8: BBN
        $sheet->setCellValue('A8', 'BBN :');
        $sheet->getStyle("A8:{$lastColLetter}8")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('66FFFF');
        $sheet->getStyle("A8:{$lastColLetter}8")->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A8")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A8:{$lastColLetter}8")->applyFromArray($thinBorder);

        // Row 9: Pemakaian
        $sheet->setCellValue('A9', 'Pemakaian :');
        $sheet->getStyle("A9:{$lastColLetter}9")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('66FFFF');
        $sheet->getStyle("A9:{$lastColLetter}9")->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A9")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A9:{$lastColLetter}9")->applyFromArray($thinBorder);

        // Row 10: Qty Unit
        $sheet->setCellValue('A10', 'Qty Unit :');
        $sheet->getStyle("A10:{$lastColLetter}10")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('66FFFF');
        $sheet->getStyle("A10:{$lastColLetter}10")->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A10")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A10:{$lastColLetter}10")->applyFromArray($thinBorder);

        // Vehicle metadata columns (rows 5 to 10)
        $cIdx = 2;
        foreach ($vehicles as $v) {
            $cLet = Coordinate::stringFromColumnIndex($cIdx);
            $sheet->setCellValue("{$cLet}5", $v->brand);
            $sheet->setCellValue("{$cLet}6", $v->vehicle_type);
            $sheet->setCellValue("{$cLet}7", $v->nik);
            $sheet->setCellValue("{$cLet}8", $v->bbn);
            $sheet->setCellValue("{$cLet}9", $v->pemakaian);
            $sheet->setCellValue("{$cLet}10", (int) ($v->qty ?: 1));
            $sheet->getStyle("{$cLet}5:{$cLet}10")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("{$cLet}10")->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("{$cLet}6")->getAlignment()->setWrapText(true);
            $cIdx++;
        }

        // Row 11: Harga OTR
        $sheet->setCellValue('A11', 'Harga OTR');
        $sheet->getStyle('A11')->getFont()->setName('Times New Roman')->setBold(true);
        $sheet->getStyle("A11:{$lastColLetter}11")->applyFromArray($thinBorder);
        $cIdx = 2;
        foreach ($vehicles as $v) {
            $cLet = Coordinate::stringFromColumnIndex($cIdx);
            $sheet->setCellValue("{$cLet}11", (float) $v->harga_otr);
            $sheet->getStyle("{$cLet}11")->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("{$cLet}11")->getNumberFormat()->setFormatCode($numFormat);
            $cIdx++;
        }

        if (!$isSmd) {
            // ==========================================
            // BU AB SPECIFIC ROWS (Includes Diskon & Nett)
            // ==========================================
            // Row 12: Diskon
            $sheet->setCellValue('A12', 'Diskon');
            $sheet->getStyle('A12')->getFont()->setName('Times New Roman');
            $sheet->getStyle("A12:{$lastColLetter}12")->applyFromArray($thinBorder);
            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue("{$cLet}12", (float) $v->diskon);
                $sheet->getStyle("{$cLet}12")->getFont()->setName('Calibri')->setBold(true);
                $sheet->getStyle("{$cLet}12")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }

            // Row 13: Harga Nett (= OTR - Diskon)
            $sheet->setCellValue('A13', 'Harga Nett');
            $sheet->getStyle('A13')->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("A13:{$lastColLetter}13")->applyFromArray($thinBorder);
            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue("{$cLet}13", "={$cLet}11-{$cLet}12");
                $sheet->getStyle("{$cLet}13")->getFont()->setName('Calibri')->setBold(true);
                $sheet->getStyle("{$cLet}13")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }

            // Row 14: Blank
            $sheet->getStyle("A14:{$lastColLetter}14")->applyFromArray($thinBorder);

            // Row 15: Estimasi kenaikan harga
            $sheet->setCellValue('A15', 'Estimasi kenaikan harga');
            $sheet->getStyle('A15')->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("A15:{$lastColLetter}15")->applyFromArray($thinBorder);
            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue("{$cLet}15", (float) $v->estimasi_kenaikan);
                $sheet->getStyle("{$cLet}15")->getFont()->setName('Calibri')->setBold(true);
                $sheet->getStyle("{$cLet}15")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }

            // Row 16: Blank
            $sheet->getStyle("A16:{$lastColLetter}16")->applyFromArray($thinBorder);

            // Row 17: Harga setelah estimasi kenaikan (= Nett + Estimasi)
            $sheet->setCellValue('A17', 'Harga setelah estimasi kenaikan');
            $sheet->getStyle('A17')->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("A17:{$lastColLetter}17")->applyFromArray($thinBorder);
            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue("{$cLet}17", "={$cLet}13+{$cLet}15");
                $sheet->getStyle("{$cLet}17")->getFont()->setName('Calibri')->setBold(true);
                $sheet->getStyle("{$cLet}17")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }

            // Row 18: Blank
            $sheet->getStyle("A18:{$lastColLetter}18")->applyFromArray($thinBorder);

            // Row 19: Tambahan :
            $sheet->setCellValue('A19', 'Tambahan : ');
            $sheet->getStyle('A19')->getFont()->setName('Calibri');
            $sheet->getStyle("A19:{$lastColLetter}19")->applyFromArray($thinBorder);

            $currRow = 20;
            $accStartRow = 20;
            $hargaSetelahRow = 17;
        } else {
            // ==========================================
            // SMD SPECIFIC ROWS (NO Diskon, NO Nett)
            // ==========================================
            // Row 12: Blank
            $sheet->getStyle("A12:{$lastColLetter}12")->applyFromArray($thinBorder);

            // Row 13: Estimasi kenaikan harga (net of Diskon, floored at 0 so SMD total aligns with BU AB without exposing Diskon)
            $sheet->setCellValue('A13', 'Estimasi kenaikan harga');
            $sheet->getStyle('A13')->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("A13:{$lastColLetter}13")->applyFromArray($thinBorder);
            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $smdEstimasi = max(0.0, (float) $v->estimasi_kenaikan - (float) $v->diskon);
                $sheet->setCellValue("{$cLet}13", $smdEstimasi);
                $sheet->getStyle("{$cLet}13")->getFont()->setName('Calibri')->setBold(true);
                $sheet->getStyle("{$cLet}13")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }

            // Row 14: Blank
            $sheet->getStyle("A14:{$lastColLetter}14")->applyFromArray($thinBorder);

            // Row 15: Harga setelah estimasi kenaikan (= OTR + Estimasi, NO DISKON!)
            $sheet->setCellValue('A15', 'Harga setelah estimasi kenaikan');
            $sheet->getStyle('A15')->getFont()->setName('Times New Roman')->setBold(true);
            $sheet->getStyle("A15:{$lastColLetter}15")->applyFromArray($thinBorder);
            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue("{$cLet}15", "={$cLet}11+{$cLet}13");
                $sheet->getStyle("{$cLet}15")->getFont()->setName('Calibri')->setBold(true);
                $sheet->getStyle("{$cLet}15")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }

            // Row 16: Blank
            $sheet->getStyle("A16:{$lastColLetter}16")->applyFromArray($thinBorder);

            // Row 17: Tambahan :
            $sheet->setCellValue('A17', 'Tambahan : ');
            $sheet->getStyle('A17')->getFont()->setName('Calibri');
            $sheet->getStyle("A17:{$lastColLetter}17")->applyFromArray($thinBorder);

            $currRow = 18;
            $accStartRow = 18;
            $hargaSetelahRow = 15;
        }

        // Accessories rows
        foreach ($accNames as $accName) {
            $sheet->setCellValue("A{$currRow}", $accName);
            $sheet->getStyle("A{$currRow}")->getFont()->setName('Calibri');
            $sheet->getStyle("A{$currRow}:{$lastColLetter}{$currRow}")->applyFromArray($thinBorder);

            $cIdx = 2;
            foreach ($vehicles as $v) {
                $cLet = Coordinate::stringFromColumnIndex($cIdx);
                $foundAcc = $v->accessories->firstWhere('accessory_name', $accName);
                $amt = $foundAcc ? (float) $foundAcc->amount : 0;
                $sheet->setCellValue("{$cLet}{$currRow}", $amt);
                $sheet->getStyle("{$cLet}{$currRow}")->getFont()->setName('Calibri');
                $sheet->getStyle("{$cLet}{$currRow}")->getNumberFormat()->setFormatCode($numFormat);
                $cIdx++;
            }
            $currRow++;
        }

        $accEndRow = max($accStartRow, $currRow - 1);

        // Blank row after accessories
        $sheet->getStyle("A{$currRow}:{$lastColLetter}{$currRow}")->applyFromArray($thinBorder);
        $currRow++;

        // Total Acc row
        $totalAccRow = $currRow;
        $sheet->setCellValue("A{$totalAccRow}", 'Total Acc');
        $sheet->getStyle("A{$totalAccRow}")->getFont()->setName('Calibri');
        $sheet->getStyle("A{$totalAccRow}:{$lastColLetter}{$totalAccRow}")->applyFromArray($thinBorder);
        $cIdx = 2;
        foreach ($vehicles as $v) {
            $cLet = Coordinate::stringFromColumnIndex($cIdx);
            if (!empty($accNames)) {
                $sheet->setCellValue("{$cLet}{$totalAccRow}", "=SUM({$cLet}{$accStartRow}:{$cLet}{$accEndRow})");
            } else {
                $sheet->setCellValue("{$cLet}{$totalAccRow}", 0);
            }
            $sheet->getStyle("{$cLet}{$totalAccRow}")->getFont()->setName('Calibri');
            $sheet->getStyle("{$cLet}{$totalAccRow}")->getNumberFormat()->setFormatCode($numFormat);
            $cIdx++;
        }
        $currRow++;

        // Blank row after Total Acc
        $sheet->getStyle("A{$currRow}:{$lastColLetter}{$currRow}")->applyFromArray($thinBorder);
        $currRow++;

        // Harga Unit + Aksesoris row
        $grandTotalRow = $currRow;
        $sheet->setCellValue("A{$grandTotalRow}", 'Harga Unit + Aksesoris');
        $sheet->getStyle("A{$grandTotalRow}")->getFont()->setName('Calibri')->setBold(true);
        $sheet->getStyle("A{$grandTotalRow}:{$lastColLetter}{$grandTotalRow}")->applyFromArray($thinBorder);
        $cIdx = 2;
        foreach ($vehicles as $v) {
            $cLet = Coordinate::stringFromColumnIndex($cIdx);
            $sheet->setCellValue("{$cLet}{$grandTotalRow}", "={$cLet}{$hargaSetelahRow}+{$cLet}{$totalAccRow}");
            $sheet->getStyle("{$cLet}{$grandTotalRow}")->getFont()->setName('Calibri')->setBold(true);
            $sheet->getStyle("{$cLet}{$grandTotalRow}")->getNumberFormat()->setFormatCode($numFormat);
            $cIdx++;
        }
        $currRow++;

        // Row: Note per vehicle column
        $vehicleNoteRow = $currRow;
        $sheet->setCellValue("A{$vehicleNoteRow}", 'Note :');
        $sheet->getStyle("A{$vehicleNoteRow}")->getFont()->setName('Calibri')->setBold(true);
        $sheet->getStyle("A{$vehicleNoteRow}:{$lastColLetter}{$vehicleNoteRow}")->applyFromArray($thinBorder);
        $sheet->getStyle("A{$vehicleNoteRow}:{$lastColLetter}{$vehicleNoteRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        $maxNoteLines = 1;
        $cIdx = 2;
        foreach ($vehicles as $v) {
            $cLet = Coordinate::stringFromColumnIndex($cIdx);
            $noteContent = $v->note ?? '';
            $sheet->setCellValue("{$cLet}{$vehicleNoteRow}", $noteContent);
            $sheet->getStyle("{$cLet}{$vehicleNoteRow}")->getFont()->setName('Calibri');
            $sheet->getStyle("{$cLet}{$vehicleNoteRow}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            
            if (!empty($noteContent)) {
                $lines = count(explode("\n", str_replace("\r", "", $noteContent)));
                $maxNoteLines = max($maxNoteLines, $lines);
            }
            $cIdx++;
        }
        // Set dynamic row height for vehicle notes row
        $sheet->getRowDimension($vehicleNoteRow)->setRowHeight(max(24, $maxNoteLines * 18));
        $currRow++;

        // 2 blank rows without borders
        $currRow += 2;

        // Master Notes row
        $notesText = 'Notes :' . ($costing->notes ? "\n" . $costing->notes : '');
        $sheet->setCellValue("A{$currRow}", $notesText);
        $sheet->getStyle("A{$currRow}")->getFont()->setName('Calibri')->setBold(true);
        $sheet->getStyle("A{$currRow}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        if (!empty($costing->notes)) {
            $masterLines = count(explode("\n", str_replace("\r", "", $costing->notes))) + 1;
            $sheet->getRowDimension($currRow)->setRowHeight(max(24, $masterLines * 18));
        }

        // Column widths - dynamically fit the longest vehicle names and descriptions
        $sheet->getColumnDimension('A')->setWidth(32);
        $cIdx = 2;
        foreach ($vehicles as $v) {
            $vTypeLen = mb_strlen($v->vehicle_type ?? '');
            $brandLen = mb_strlen($v->brand ?? '');
            $longest = max($vTypeLen, $brandLen, 24);
            // Allow column to expand comfortably (minimum 32, up to 44)
            $colWidth = max(32, min(44, $longest + 3));
            $sheet->getColumnDimensionByColumn($cIdx)->setWidth($colWidth);
            $cIdx++;
        }
        for ($col = $cIdx; $col <= max(2, $colCount + 1); $col++) {
            $sheet->getColumnDimensionByColumn($col)->setWidth(30);
        }

        // Page setup for printing in Excel (Landscape, fit to page width)
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * Build the Alokasi Unit sheet (Summary Qty per Provinsi & Lokasi Pemakaian).
     */
    private function buildAlokasiSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, Costing $costing): void
    {
        $sheet->setTitle('Alokasi Unit');

        $thinBorder = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
        ];

        $boldBorder = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];

        // Header Title Block
        $sheet->setCellValue('A1', 'REKAPITULASI ALOKASI QUANTITY UNIT KENDARAAN');
        $sheet->getStyle('A1')->getFont()->setName('Calibri')->setBold(true)->setSize(14)->getColor()->setRGB('1E3A8A');

        $dateFormatted = $costing->created_at ? $costing->created_at->format('d/m/Y') : now()->format('d/m/Y');
        $sheet->setCellValue('A2', "Customer / Project: {$costing->customer_name} | Costing No: {$costing->costing_number} | Tanggal: {$dateFormatted}");
        $sheet->getStyle('A2')->getFont()->setName('Calibri')->setItalic(true)->setSize(10)->getColor()->setRGB('4B5563');

        // Aggregate vehicles by Provinsi and Lokasi Pemakaian (strictly region-sorted regardless of vehicle type)
        $sortedVehicles = CostingVehicle::sortVehicles($costing->vehicles, false);

        $summary = [];
        foreach ($sortedVehicles as $v) {
            $prov = strtoupper(trim($v->provinsi ?: 'UNSPECIFIED'));
            $loc = trim($v->pemakaian ?: 'Standard');
            $qty = (int) ($v->qty ?: 1);

            if (!isset($summary[$prov])) {
                $summary[$prov] = [
                    'pulau' => strtoupper(trim($v->getDisplayPulau() ?: ($v->pulau ?: ''))),
                    'locations' => [],
                    'subtotal' => 0,
                ];
            }
            if (!isset($summary[$prov]['locations'][$loc])) {
                $summary[$prov]['locations'][$loc] = 0;
            }
            $summary[$prov]['locations'][$loc] += $qty;
            $summary[$prov]['subtotal'] += $qty;
        }

        // Table 1: Detailed Breakdown Table (Columns A - D)
        // A: NO, B: PROVINSI, C: LOKASI PEMAKAIAN, D: QUANTITY
        $sheet->setCellValue('A4', 'NO');
        $sheet->setCellValue('B4', 'PROVINSI');
        $sheet->setCellValue('C4', 'LOKASI PEMAKAIAN');
        $sheet->setCellValue('D4', 'QUANTITY');

        $sheet->getStyle('A4:D4')->getFont()->setName('Calibri')->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:D4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet->getStyle('A4:D4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(4)->setRowHeight(28);
        $sheet->getStyle('A4:D4')->applyFromArray($boldBorder);

        $rowIdx = 5;
        $no = 1;
        $startDataRow = 5;

        foreach ($summary as $provName => $pData) {
            foreach ($pData['locations'] as $locName => $qtyVal) {
                $sheet->setCellValue("A{$rowIdx}", $no++);
                $sheet->setCellValue("B{$rowIdx}", $provName);
                $sheet->setCellValue("C{$rowIdx}", $locName);
                $sheet->setCellValue("D{$rowIdx}", $qtyVal);

                $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("D{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle("D{$rowIdx}")->getNumberFormat()->setFormatCode('_(* #,##0_);_(* (#,##0);_(* "-"??_);_(@_)');
                $sheet->getStyle("A{$rowIdx}:D{$rowIdx}")->applyFromArray($thinBorder);
                $rowIdx++;
            }
        }

        $endDataRow = max($startDataRow, $rowIdx - 1);

        // Bottom Total Row for Table 1
        $sheet->mergeCells("A{$rowIdx}:C{$rowIdx}");
        $sheet->setCellValue("A{$rowIdx}", 'TOTAL QUANTITY');
        if ($endDataRow >= $startDataRow) {
            $sheet->setCellValue("D{$rowIdx}", "=SUM(D{$startDataRow}:D{$endDataRow})");
        } else {
            $sheet->setCellValue("D{$rowIdx}", 0);
        }

        $sheet->getStyle("A{$rowIdx}:D{$rowIdx}")->getFont()->setName('Calibri')->setBold(true)->setSize(11);
        $sheet->getStyle("A{$rowIdx}:D{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDE9FE');
        $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("D{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("D{$rowIdx}")->getNumberFormat()->setFormatCode('_(* #,##0_);_(* (#,##0);_(* "-"??_);_(@_)');
        $sheet->getStyle("A{$rowIdx}:D{$rowIdx}")->applyFromArray($boldBorder);
        $sheet->getRowDimension($rowIdx)->setRowHeight(24);

        // Table 2: Province Rollup Summary Table (Columns F - G)
        // F: PROVINSI, G: TOTAL QTY
        $sheet->setCellValue('F4', 'PROVINSI');
        $sheet->setCellValue('G4', 'TOTAL QTY');

        $sheet->getStyle('F4:G4')->getFont()->setName('Calibri')->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('F4:G4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet->getStyle('F4:G4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('F4:G4')->applyFromArray($boldBorder);

        $pRowIdx = 5;
        $startPRow = 5;
        foreach ($summary as $provName => $pData) {
            $sheet->setCellValue("F{$pRowIdx}", $provName);
            $sheet->setCellValue("G{$pRowIdx}", $pData['subtotal']);

            $sheet->getStyle("F{$pRowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("G{$pRowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$pRowIdx}")->getFont()->setName('Calibri')->setBold(true);
            $sheet->getStyle("G{$pRowIdx}")->getNumberFormat()->setFormatCode('_(* #,##0_);_(* (#,##0);_(* "-"??_);_(@_)');
            $sheet->getStyle("F{$pRowIdx}:G{$pRowIdx}")->applyFromArray($thinBorder);
            $pRowIdx++;
        }

        $endPRow = max($startPRow, $pRowIdx - 1);

        // Bottom Total Row for Table 2
        $sheet->setCellValue("F{$pRowIdx}", 'TOTAL');
        if ($endPRow >= $startPRow) {
            $sheet->setCellValue("G{$pRowIdx}", "=SUM(G{$startPRow}:G{$endPRow})");
        } else {
            $sheet->setCellValue("G{$pRowIdx}", 0);
        }

        $sheet->getStyle("F{$pRowIdx}:G{$pRowIdx}")->getFont()->setName('Calibri')->setBold(true)->setSize(11);
        $sheet->getStyle("F{$pRowIdx}:G{$pRowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDE9FE');
        $sheet->getStyle("F{$pRowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("G{$pRowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("G{$pRowIdx}")->getNumberFormat()->setFormatCode('_(* #,##0_);_(* (#,##0);_(* "-"??_);_(@_)');
        $sheet->getStyle("F{$pRowIdx}:G{$pRowIdx}")->applyFromArray($boldBorder);
        $sheet->getRowDimension($pRowIdx)->setRowHeight(24);

        // Column widths
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(26);
        $sheet->getColumnDimension('C')->setWidth(34);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(6);
        $sheet->getColumnDimension('F')->setWidth(26);
        $sheet->getColumnDimension('G')->setWidth(18);

        // Page setup
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * Export Costing List summary report for a specific month as Excel.
     */
    public function exportMonthlyList(string $monthYear): StreamedResponse
    {
        $parts = explode('-', $monthYear);
        $year  = !empty($parts[0]) && is_numeric($parts[0]) ? (int) $parts[0] : (int) date('Y');
        $month = !empty($parts[1]) && is_numeric($parts[1]) && (int) $parts[1] >= 1 && (int) $parts[1] <= 12
            ? (int) $parts[1]
            : (int) date('m');

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
        $endDate   = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();

        $costings = Costing::with(['creator', 'vehicles'])
            ->whereBetween('tanggal_fph', [$startDate, $endDate])
            ->orderBy('tanggal_fph', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Costing Report');

        // Month Title in Indonesian
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $namaBulan = ($bulanNames[$month] ?? date('F')) . ' ' . $year;

        // Title Block
        $sheet->setCellValue('A1', 'LAPORAN DAFTAR COSTING BULANAN');
        $sheet->setCellValue('A2', "Periode Tgl FPH: {$namaBulan} | Dicetak: " . now()->format('d/m/Y H:i') . " | Total: " . $costings->count() . ' Costing');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('4B5563');

        // Table Headers
        $headers = [
            'A4' => 'NO',
            'B4' => 'COSTING NO',
            'C4' => 'CUSTOMER / INSTANSI',
            'D4' => 'FPH TYPE',
            'E4' => 'VEHICLES COMPARED',
            'F4' => 'TOTAL QTY UNIT',
            'G4' => 'PRICE RANGE (UNIT + ACC)',
            'H4' => 'CREATED BY',
            'I4' => 'CREATED DATE',
            'J4' => 'TANGGAL FPH',
            'K4' => 'TANGGAL REVISI FPH',
            'L4' => 'NAMA SMD',
            'M4' => 'TANGGAL EMAIL KE SMD',
            'N4' => 'STATUS',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Header Styling
        $sheet->getStyle('A4:N4')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:N4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet->getStyle('A4:N4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(4)->setRowHeight(28);

        $thinBorder = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
        ];

        $rowIdx = 5;
        foreach ($costings as $idx => $costing) {
            $minPrice = (float) ($costing->vehicles->min('grand_total') ?? 0);
            $maxPrice = (float) ($costing->vehicles->max('grand_total') ?? 0);
            $totalQty = (int) $costing->vehicles->sum('qty');
            if ($totalQty <= 0) $totalQty = $costing->vehicles->count();

            $priceRange = ($minPrice === $maxPrice)
                ? 'Rp ' . number_format($minPrice, 0, ',', '.')
                : 'Rp ' . number_format($minPrice, 0, ',', '.') . ' - Rp ' . number_format($maxPrice, 0, ',', '.');

            $statusLabel = 'Saved';
            if ($costing->isDraft()) {
                $statusLabel = 'Draft';
            } elseif ($costing->isTender()) {
                if ($costing->isPendingApproval()) {
                    $statusLabel = 'Pending Manager Approval';
                } elseif ($costing->isApproved()) {
                    $statusLabel = 'Approved (Manager)';
                } elseif ($costing->isRejected()) {
                    $statusLabel = 'Rejected (Manager)';
                }
            }

            $sheet->setCellValue("A{$rowIdx}", $idx + 1);
            $sheet->setCellValue("B{$rowIdx}", $costing->costing_number);
            $sheet->setCellValue("C{$rowIdx}", $costing->customer_name);
            $sheet->setCellValue("D{$rowIdx}", strtoupper($costing->fph_type ?? 'RETAIL'));
            $sheet->setCellValue("E{$rowIdx}", $costing->vehicles->count() . ' vehicle(s)');
            $sheet->setCellValue("F{$rowIdx}", $totalQty . ' unit(s)');
            $sheet->setCellValue("G{$rowIdx}", $priceRange);
            $sheet->setCellValue("H{$rowIdx}", $costing->creator->name ?? '—');
            $sheet->setCellValue("I{$rowIdx}", $costing->created_at->format('d/m/Y H:i'));
            $sheet->setCellValue("J{$rowIdx}", $costing->tanggal_fph ? $costing->tanggal_fph->format('d/m/Y') : '—');
            $sheet->setCellValue("K{$rowIdx}", $costing->tanggal_revisi_fph ? $costing->tanggal_revisi_fph->format('d/m/Y') : '—');
            $sheet->setCellValue("L{$rowIdx}", $costing->smd ?: '—');
            $sheet->setCellValue("M{$rowIdx}", $costing->tanggal_email_smd ? $costing->tanggal_email_smd->format('d/m/Y') : '—');
            $sheet->setCellValue("N{$rowIdx}", $statusLabel);

            // Row alignment & formatting
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('2563EB');
            $sheet->getStyle("D{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowIdx}:F{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I{$rowIdx}:K{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("M{$rowIdx}:N{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Zebra striping
            if ($rowIdx % 2 === 0) {
                $sheet->getStyle("A{$rowIdx}:N{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F9FAFB');
            }

            $rowIdx++;
        }

        $lastRow = max(5, $rowIdx - 1);
        $sheet->getStyle("A4:N{$lastRow}")->applyFromArray($thinBorder);

        // Auto column widths
        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Costing_Report_{$year}_" . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . ".xlsx";

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
