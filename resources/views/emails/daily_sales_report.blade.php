<!DOCTYPE html>
<html>
<head>
    <title>Daily Sales Report</title>
</head>
<body>
    <h1>Daily Sales Report for {{ $reportData['date'] }}</h1>
    <p><strong>Total Orders:</strong> {{ $reportData['total_orders'] }}</p>
    <p><strong>Total Sales:</strong> ${{ number_format($reportData['total_sales'], 2) }}</p>
    <p><strong>Total Tax:</strong> ${{ number_format($reportData['total_tax'], 2) }}</p>
</body>
</html>
