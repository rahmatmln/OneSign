<?php
/**
 * OneSign - PDF Processing Engine
 * Menggunakan FPDF dan FPDI untuk injeksi tanda tangan digital, QR Code, dan Dynamic Security Watermark
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../vendor/autoload.php';

use setasign\Fpdi\Fpdi;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Data\QRMatrix;
use PdfDecompressor\Normalizer;

class OneSignPdfEngine extends Fpdi {
    protected int $angle = 0;
    protected array $extgstates = [];

    /**
     * Mengatur derajat rotasi untuk efek watermark diagonal
     */
    public function Rotate(int $angle, int|float $x = -1, int|float $y = -1): void {
        if ($x == -1) $x = $this->x;
        if ($y == -1) $y = $this->y;

        if ($this->angle != 0) {
            $this->_out('Q');
        }

        $this->angle = $angle;

        if ($angle != 0) {
            $angle *= M_PI / 180;
            $c = cos($angle);
            $s = sin($angle);
            $cx = $x * $this->k;
            $cy = ($this->h - $y) * $this->k;
            $this->_out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm', $c, $s, -$s, $c, $cx, $cy, -$cx, -$cy));
        }
    }

    /**
     * Mengatur tingkat transparansi (alpha channel) elemen PDF secara dinamis
     */
    public function SetAlpha(float $alpha, string $bm = 'Normal'): void {
        $gs = $this->AddExtGState(['ca' => $alpha, 'CA' => $alpha, 'BM' => '/' . $bm]);
        $this->SetExtGState($gs);
    }

    public function AddExtGState(array $parms): int {
        $n = count($this->extgstates) + 1;
        $this->extgstates[$n]['parms'] = $parms;
        return $n;
    }

    public function SetExtGState(int $gs): void {
        $this->_out(sprintf('/GS%d gs', $gs));
    }

    protected function _enddoc(): void {
        if (!empty($this->extgstates) && $this->PDFVersion < '1.4') {
            $this->PDFVersion = '1.4';
        }
        parent::_enddoc();
    }

    protected function _putextgstates(): void {
        for ($i = 1; $i <= count($this->extgstates); $i++) {
            $this->_newobj();
            $this->extgstates[$i]['n'] = $this->n;
            $this->_put('<</Type /ExtGState');
            $parms = $this->extgstates[$i]['parms'];
            $this->_put(sprintf('/ca %.3F', $parms['ca']));
            $this->_put(sprintf('/CA %.3F', $parms['CA']));
            $this->_put('/BM ' . $parms['BM']);
            $this->_put('>>');
            $this->_put('endobj');
        }
    }

    protected function _putresourcedict(): void {
        parent::_putresourcedict();
        if (!empty($this->extgstates)) {
            $this->_put('/ExtGState <<');
            foreach ($this->extgstates as $k => $extgstate) {
                $this->_put('/GS' . $k . ' ' . $extgstate['n'] . ' 0 R');
            }
            $this->_put('>>');
        }
    }

    protected function _putresources(): void {
        $this->_putextgstates();
        parent::_putresources();
    }

    public function _beginpage($orientation, $size, $rotation): void {
        parent::_beginpage($orientation, $size, $rotation);
        if ($this->angle != 0) {
            $this->Rotate($this->angle);
        }
    }

    public function _endpage(): void {
        if ($this->angle != 0) {
            $this->angle = 0;
            $this->_out('Q');
        }
        parent::_endpage();
    }

    private static function encodePdfText(string $text): string {
        if ($text === '' || !function_exists('iconv')) {
            return $text;
        }
        $converted = @iconv('UTF-8', 'WINDOWS-1252//TRANSLIT//IGNORE', $text);
        return $converted !== false ? $converted : $text;
    }

    /**
     * Memastikan berkas PDF kompatibel dengan parser FPDI.
     * Mengonversi berkas PDF 1.5+ (Cross-Reference Streams / Object Streams)
     * menjadi struktur PDF standar agar dapat dibaca oleh FPDI tanpa error kompresi.
     */
    public static function prepareReadablePdf(string $sourcePath): string {
        if (!file_exists($sourcePath) || filesize($sourcePath) === 0) {
            return $sourcePath;
        }

        try {
            if (class_exists(Normalizer::class)) {
                $content = file_get_contents($sourcePath);
                if ($content !== false && Normalizer::isCompressed($content)) {
                    $normDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'onesign_norm';
                    if (!is_dir($normDir)) {
                        @mkdir($normDir, 0777, true);
                    }
                    $normalizedFile = $normDir . DIRECTORY_SEPARATOR . 'norm_' . md5($sourcePath . filemtime($sourcePath)) . '.pdf';
                    if (!file_exists($normalizedFile) || filesize($normalizedFile) === 0) {
                        $tmpFile = $normalizedFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
                        $normalizer = new Normalizer();
                        $normalizer->normalizeFile($sourcePath, $tmpFile);
                        if (file_exists($tmpFile) && filesize($tmpFile) > 0) {
                            @rename($tmpFile, $normalizedFile);
                        }
                        if (file_exists($tmpFile)) {
                            @unlink($tmpFile);
                        }
                    }
                    if (file_exists($normalizedFile) && filesize($normalizedFile) > 0) {
                        return $normalizedFile;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('PDF Normalizer notice: ' . $e->getMessage());
        }

        return $sourcePath;
    }

    /**
     * Menghasilkan gambar QR code PNG dari sebuah URL
     */
    public static function generateQrCode(string $data, string $outputPath): void {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale'           => 8,
            'outputBase64'    => false,
            'quietzoneSize'   => 1,
            'moduleValues'    => [
                QRMatrix::M_DARKMODULE       => [0, 35, 111],
                QRMatrix::M_DATA_DARK        => [0, 35, 111],
                QRMatrix::M_FINDER_DARK      => [0, 35, 111],
                QRMatrix::M_ALIGNMENT_DARK   => [0, 35, 111],
                QRMatrix::M_TIMING_DARK      => [0, 35, 111],
                QRMatrix::M_FORMAT_DARK      => [0, 35, 111],
                QRMatrix::M_VERSION_DARK     => [0, 35, 111],
                QRMatrix::M_FINDER_DOT       => [0, 35, 111],
            ],
        ]);
        $qrData = (new QRCode($options))->render($data);
        file_put_contents($outputPath, $qrData);
    }

    /**
     * Menginjeksi gambar tanda tangan dan identitas penandatangan ke berkas PDF asli
     */
    public static function stampSignature(
        string $sourcePdfPath,
        string $outputSignedPath,
        int $targetPage,
        string $sigImagePath,
        float $posX,
        float $posY,
        float $boxWidth,
        float $boxHeight,
        string $signerName = '',
        string $signerNip = '',
        string $qrImagePath = '',
        string $docLabel = ''
    ): bool {
        try {
            $cleanSource = self::prepareReadablePdf($sourcePdfPath);

            $pdf = new self('P', 'pt'); // Satuan Points (72 DPI) sesuai PDF.js
            $pdf->SetAutoPageBreak(false); // Cegah FPDF membuat halaman baru otomatis saat stempel di dekat batas bawah
            $pageCount = $pdf->setSourceFile($cleanSource);
            $targetPage = max(1, min($targetPage, $pageCount));

            for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                $tplId = $pdf->importPage($pageNum);
                $size  = $pdf->getTemplateSize($tplId);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tplId);

                // Suntikkan gambar TTD dan identitas penandatangan jika ini adalah halaman target
                if ($pageNum === $targetPage) {
                    $safeX = max(10, min($posX, $size['width'] - $boxWidth - 10));
                    $safeY = max(10, min($posY, $size['height'] - $boxHeight - 10));

                    $scaleFactor = $boxWidth / 170.0;
                    $sigHeight = $boxHeight * 0.58;

                    // Gambar Tanda Tangan
                    if (!empty($sigImagePath) && file_exists($sigImagePath)) {
                        $pdf->Image(
                            $sigImagePath,
                            $safeX + (10 * $scaleFactor),
                            $safeY + (2 * $scaleFactor),
                            $boxWidth - (20 * $scaleFactor),
                            $sigHeight,
                            'PNG'
                        );
                    }

                    // Garis Bawah Pembatas Tanda Tangan
                    $lineY = $safeY + $sigHeight + (2 * $scaleFactor);
                    $pdf->SetDrawColor(15, 23, 42); // Navy tua
                    $pdf->SetLineWidth(0.75 * $scaleFactor);
                    $pdf->Line(
                        $safeX + (5 * $scaleFactor),
                        $lineY,
                        $safeX + $boxWidth - (5 * $scaleFactor),
                        $lineY
                    );

                    // Nama Terang & Gelar Penandatangan
                    $fontSizeName = max(6.5, min(10.0, 9.0 * $scaleFactor));
                    $pdf->SetFont('Helvetica', 'B', $fontSizeName);
                    $pdf->SetTextColor(15, 23, 42);
                    $pdf->SetXY($safeX, $lineY + (1.5 * $scaleFactor));
                    $pdf->Cell($boxWidth, 9 * $scaleFactor, self::encodePdfText($signerName), 0, 1, 'C');

                    // NIP Penandatangan
                    $fontSizeInfo = max(5.5, min(8.0, 7.5 * $scaleFactor));
                    $pdf->SetFont('Helvetica', '', $fontSizeInfo);
                    $infoText = !empty($signerNip) ? 'NIP. ' . $signerNip : '';
                    $pdf->SetTextColor(71, 85, 105); // Slate
                    $pdf->SetXY($safeX, $lineY + (1.5 * $scaleFactor) + (8.5 * $scaleFactor));
                    $pdf->Cell($boxWidth, 8 * $scaleFactor, self::encodePdfText($infoText), 0, 1, 'C');

                    // Tempelkan QR code verifikasi di samping tanda tangan (pindah kiri/bawah/atas bila tepi sempit)
                    if (!empty($qrImagePath) && file_exists($qrImagePath)) {
                        $qrGap = 6 * $scaleFactor;
                        $sigTopY = $safeY;
                        $sigBottomY = $lineY + (18 * $scaleFactor);
                        $sigTotalHeight = $sigBottomY - $sigTopY;

                        $pad = 2 * $scaleFactor;
                        $labelH = 6 * $scaleFactor;
                        $sepGap = 1.5 * $scaleFactor;
                        $cardHeight = $sigTotalHeight - (1.0 * $scaleFactor);
                        $availableQrSize = $cardHeight - (2 * $pad) - $sepGap - $labelH;

                        if ($availableQrSize < 24) {
                            $qrImgSize = 24;
                            $cardHeight = $qrImgSize + (2 * $pad) + $sepGap + $labelH;
                        } else {
                            $qrImgSize = $availableQrSize;
                        }
                        $cardWidth = $qrImgSize + (2 * $pad);

                        $qrX = $safeX + $boxWidth + $qrGap;
                        $qrY = $sigTopY + (0.5 * $scaleFactor);

                        if ($qrX + $cardWidth > $size['width'] - 10) {
                            if ($safeX - $cardWidth - $qrGap >= 10) {
                                $qrX = $safeX - $cardWidth - $qrGap;
                            } else {
                                $qrX = max(10, min($safeX + (($boxWidth - $cardWidth) / 2), $size['width'] - $cardWidth - 10));
                                $qrY = ($sigBottomY + $qrGap + $cardHeight <= $size['height'] - 10)
                                    ? $sigBottomY + $qrGap
                                    : max(10, $safeY - $cardHeight - $qrGap);
                            }
                        }
                        $qrY = max(10, min($qrY, $size['height'] - $cardHeight - 10));

                        $pdf->SetDrawColor(180, 195, 220);
                        $pdf->SetFillColor(255, 255, 255);
                        $pdf->SetLineWidth(0.5 * $scaleFactor);
                        $pdf->Rect($qrX, $qrY, $cardWidth, $cardHeight, 'DF');

                        $qrImgX = $qrX + $pad;
                        $qrImgY = $qrY + $pad;
                        $pdf->Image($qrImagePath, $qrImgX, $qrImgY, $qrImgSize, $qrImgSize, 'PNG');

                        $qrLineY = $qrImgY + $qrImgSize + ($sepGap / 2);
                        $pdf->Line($qrX, $qrLineY, $qrX + $cardWidth, $qrLineY);

                        $qrLabelSize = max(4.5, round(5.5 * $scaleFactor, 1));
                        $pdf->SetFont('Helvetica', 'B', $qrLabelSize);
                        $pdf->SetTextColor(30, 58, 138);
                        $qrLabelText = $docLabel !== '' ? 'Scan | ' . $docLabel : 'Scan Verifikasi';
                        if ($docLabel !== '' && $pdf->GetStringWidth($qrLabelText) > ($cardWidth - 2)) {
                            $qrLabelText = $docLabel;
                        }
                        $pdf->SetXY($qrX, $qrLineY + (0.5 * $scaleFactor));
                        $pdf->Cell($cardWidth, $labelH, $qrLabelText, 0, 0, 'C');
                    }
                }
            }

            $pdf->Output('F', $outputSignedPath);
            return true;
        } catch (\Throwable $e) {
            error_log('Gagal menginjeksi tanda tangan ke PDF: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mengalirkan pratinjau PDF ke peramban dengan security watermark halus & elegan
     * Berfungsi sebagai pengaman tangkapan layar (screen capture prevention)
     */
    public static function streamPreviewWithWatermark(
        string $pdfPath,
        array $userData,
        array $docData,
        string $previewFilename
    ): void {
        try {
            $cleanPdfPath = self::prepareReadablePdf($pdfPath);

            $pdf = new self('P', 'pt');
            $pdf->SetAutoPageBreak(false);
            $pageCount = $pdf->setSourceFile($cleanPdfPath);

            $namaPengunduh  = $userData['full_name'] ?? 'PENGGUNA';
            $identitasNomor = !empty($userData['identifier_number']) ? ' (' . $userData['identifier_number'] . ')' : '';
            $waktuAkses     = date('d/m/Y H:i') . ' WIB';

            for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                $tplId = $pdf->importPage($pageNum);
                $size  = $pdf->getTemplateSize($tplId);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tplId);

                // Watermark Keamanan Pratinjau (Opacity Ditingkatkan ~25%)
                $pdf->SetAlpha(0.25); // Opacity 25% agar terlihat tegas namun tetap transparan
                $pdf->SetTextColor(71, 85, 105); // Slate netral berbobot

                $midX = $size['width'] / 2;
                $midY = $size['height'] / 2;

                $pdf->Rotate(35, $midX, $midY);

                $line1 = 'PRATINJAU DOKUMEN ONESIGN  |  TIK PNJ';
                $pdf->SetFont('Helvetica', 'B', 15);
                $w1 = $pdf->GetStringWidth($line1);
                $pdf->Text($midX - ($w1 / 2), $midY - 8, $line1);

                $upperName = function_exists('mb_strtoupper') ? mb_strtoupper($namaPengunduh, 'UTF-8') : strtoupper($namaPengunduh);
                $line2 = self::encodePdfText('DIAKSES OLEH: ' . $upperName . $identitasNomor . '  |  ' . $waktuAkses);
                $pdf->SetFont('Helvetica', 'B', 10.5);
                $w2 = $pdf->GetStringWidth($line2);
                $pdf->Text($midX - ($w2 / 2), $midY + 11, $line2);

                // Reset rotasi dan transparansi
                $pdf->Rotate(0);
                $pdf->SetAlpha(1.0);
            }

            while (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $previewFilename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            $pdf->Output('I', $previewFilename);
            exit;

        } catch (\Throwable $e) {
            error_log('Gagal menyematkan preview watermark: ' . $e->getMessage());
            while (ob_get_level()) {
                ob_end_clean();
            }
            http_response_code(500);
            die('Gagal menyiapkan pratinjau dokumen ber-watermark.');
        }
    }

    /**
     * Mengambil data dokumen lengkap beserta penandatangan dan identitas penanda untuk preview/download.
     */
    public static function findDocumentWithSigner(\PDO $pdo, int $docId): ?array {
        $stmt = $pdo->prepare("
            SELECT 
                d.id, d.title, d.category, d.confidentiality, d.original_filename, 
                d.file_path, d.signed_file_path, d.status, d.requester_id,
                ds.signer_id, ds.page_number, ds.pos_x, ds.pos_y, ds.box_width, ds.box_height, 
                ds.signature_image_path, ds.signed_at, ds.verify_token,
                u_sign.full_name AS signer_name, u_sign.identifier_number AS signer_nip
            FROM documents d
            LEFT JOIN document_signers ds ON d.id = ds.document_id
            LEFT JOIN users u_sign ON ds.signer_id = u_sign.id
            WHERE d.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $docId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Memastikan berkas PDF bertanda tangan sah tersedia pada disk
     * Jika berkas fisik hilang atau rusak, otomatis menghasilkan ulang stempel tanda tangan dan QR Code
     */
    public static function resolveSignedDocumentPath(array $doc, ?\PDO $pdo = null): string {
        $origPath = resolveUploadPath(DIR_UPLOADS_ORIGINAL, $doc['file_path'] ?? '');
        $signedPath = resolveUploadPath(DIR_UPLOADS_SIGNED, $doc['signed_file_path'] ?? '');
        $sigPath = resolveUploadPath(DIR_UPLOADS_SIGNATURES, $doc['signature_image_path'] ?? '');

        $safeSignedName = !empty($origPath) ? 'SIGNED_' . basename($origPath) : '';
        $targetSignedPath = !empty($safeSignedName) ? DIR_UPLOADS_SIGNED . $safeSignedName : '';

        $isSignedValid = false;
        if (!empty($signedPath) && file_exists($signedPath) && filesize($signedPath) > 0) {
            try {
                $tester = new self('P', 'pt');
                $tester->setSourceFile($signedPath);
                $isSignedValid = true;
            } catch (\Throwable $e) {
                $isSignedValid = false;
            }
        }

        if (!$isSignedValid && !empty($origPath) && file_exists($origPath) && !empty($sigPath) && file_exists($sigPath)) {
            $qrFilePath = '';
            if (!empty($doc['verify_token'])) {
                $verifyUrl = BASE_URL . '/views/verify.php?token=' . $doc['verify_token'];
                $qrFileName = 'QR_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.png';
                $qrFilePath = DIR_UPLOADS_SIGNATURES . $qrFileName;
                self::generateQrCode($verifyUrl, $qrFilePath);
            }

            $stamped = self::stampSignature(
                $origPath,
                $targetSignedPath,
                (int)$doc['page_number'],
                $sigPath,
                (float)$doc['pos_x'],
                (float)$doc['pos_y'],
                (float)$doc['box_width'],
                (float)$doc['box_height'],
                $doc['signer_name'] ?? '',
                $doc['signer_nip'] ?? '',
                $qrFilePath,
                sprintf('DOC-%04d', (int)$doc['id'])
            );

            if (!empty($qrFilePath) && file_exists($qrFilePath)) {
                unlink($qrFilePath);
            }

            if ($stamped) {
                $signedPath = $targetSignedPath;
                if ($pdo) {
                    try {
                        $signedHash = hash_file('sha256', $signedPath) ?: null;
                        // Perbarui hash agar berkas hasil regenerasi tetap cocok saat diverifikasi.
                        $stmtUpd = $pdo->prepare("UPDATE documents SET signed_file_path = :path, signed_file_hash = :hash WHERE id = :id");
                        $stmtUpd->execute([':path' => $safeSignedName, ':hash' => $signedHash, ':id' => $doc['id']]);
                    } catch (\Throwable $e) {}
                }
            }
        }

        if (!empty($signedPath) && file_exists($signedPath)) {
            return $signedPath;
        }

        return '';
    }
}
