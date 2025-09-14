<?php
// This script is for handling CSV exports and does not output any HTML.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    exit('Access Denied.');
}

$report_type = $_GET['report_type'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

if (empty($report_type)) {
    exit('No report type specified.');
}

$filename = "report_{$report_type}_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

switch ($report_type) {
    case 'user_registrations':
        fputcsv($output, ['User ID', 'Full Name', 'Email', 'Phone', 'Status', 'Date Joined']);
        $data = get_user_registrations_report($start_date, $end_date);
        foreach ($data as $row) {
            fputcsv($output, [
                $row['id'],
                $row['full_name'],
                $row['email'],
                $row['phone'],
                $row['status'],
                $row['created_at']
            ]);
        }
        break;

    case 'financial_summary':
        fputcsv($output, ['Metric', 'Amount (NGN)']);
        $data = get_financial_summary_report($start_date, $end_date);
        fputcsv($output, ['Total Funding', $data['total_funding'] / 100]);
        fputcsv($output, ['Total Registration Fees', $data['total_reg_fees'] / 100]);
        fputcsv($output, ['Total Withdrawals', $data['total_withdrawals'] / 100]);
        break;
}

fclose($output);
exit();
