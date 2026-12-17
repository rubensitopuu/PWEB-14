<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/fpdf/fpdf.php';

$actor = require_roles(['admin']);
$pdo = db();

function pdf_text(?string $value): string {
    $value = trim((string)$value);
    if ($value === '') {
        return '-';
    }
    $encoded = @iconv('UTF-8', 'windows-1252//TRANSLIT', $value);
    return $encoded !== false ? $encoded : $value;
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetTitle('Laporan Rekapitulasi PPDB SMK Nusantara');
$pdf->SetAuthor(pdf_text((string)$actor['nama_lengkap']));
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(277, 8, 'LAPORAN REKAPITULASI PENDAFTARAN SISWA', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(277, 8, 'SMK NUSANTARA - TAHUN AJARAN ' . PPDB_TAHUN, 0, 1, 'C');
$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 9);
$headers = [
    ['No', 10, 'C'],
    ['No. Pendaftaran', 40, 'C'],
    ['Nama Lengkap', 58, 'L'],
    ['NISN', 30, 'C'],
    ['Jurusan', 38, 'C'],
    ['No. HP', 36, 'C'],
    ['Status', 65, 'C'],
];
foreach ($headers as [$label, $width, $align]) {
    $pdf->Cell($width, 8, $label, 1, 0, $align);
}
$pdf->Ln();

$query = "
    SELECT p.nomor_pendaftaran, s.nama_lengkap, s.nisn, s.no_hp,
           j.kode_jurusan, j.nama_jurusan, p.status
    FROM pendaftaran p
    INNER JOIN siswa s ON s.user_id = p.user_id
    INNER JOIN jurusan j ON j.id = p.jurusan_id
    WHERE p.tahun_ajaran = :tahun
    ORDER BY p.created_at DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute(['tahun' => PPDB_TAHUN]);
$rows = $stmt->fetchAll();

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Dikirim',
    'verified' => 'Terverifikasi',
    'accepted' => 'Diterima',
    'rejected' => 'Ditolak',
];

$pdf->SetFont('Arial', '', 9);
$no = 1;
foreach ($rows as $row) {
    $jurusan = $row['kode_jurusan'] . ' - ' . $row['nama_jurusan'];
    $status = $statusLabels[$row['status']] ?? ucfirst((string)$row['status']);
    $pdf->Cell(10, 7, (string)$no, 1, 0, 'C');
    $pdf->Cell(40, 7, pdf_text((string)$row['nomor_pendaftaran']), 1, 0, 'C');
    $pdf->Cell(58, 7, pdf_text((string)$row['nama_lengkap']), 1, 0, 'L');
    $pdf->Cell(30, 7, pdf_text((string)$row['nisn']), 1, 0, 'C');
    $pdf->Cell(38, 7, pdf_text($jurusan), 1, 0, 'C');
    $pdf->Cell(36, 7, pdf_text((string)$row['no_hp']), 1, 0, 'C');
    $pdf->Cell(65, 7, pdf_text($status), 1, 1, 'C');
    $no++;
}

if (!$rows) {
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(277, 8, 'Belum ada data pendaftaran.', 1, 1, 'C');
}

$pdf->Ln(3);
$pdf->SetFont('Arial', 'I', 8);
$pdf->Cell(277, 6,
    'Dicetak oleh: ' . pdf_text((string)$actor['nama_lengkap']) .
    ' (' . role_label((string)$actor['role']) . ') pada ' . date('d-m-Y H:i'),
    0, 1, 'L'
);

$pdf->Output('I', 'Laporan_PPDB_SMKNusantara.pdf');
