@php
    $regularFont = 'data:font/truetype;base64,'.base64_encode(file_get_contents(resource_path('fonts/Sarabun-Regular.ttf')));
    $boldFont = 'data:font/truetype;base64,'.base64_encode(file_get_contents(resource_path('fonts/Sarabun-Bold.ttf')));
@endphp
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>{{ $record['form_type_code'] }} {{ $record['number'] }}</title>
    <style>
        @font-face { font-family: Sarabun; src: url('{{ $regularFont }}'); }
        @font-face { font-family: Sarabun; src: url('{{ $boldFont }}'); font-weight: 700; }
        @page { size: A4; margin: 16mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Sarabun, sans-serif; color: #111827; font-size: 12px; line-height: 1.55; }
        header { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #172554; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 19px; }
        h2 { font-size: 14px; margin: 18px 0 8px; background: #eef2ff; padding: 7px 9px; }
        .meta { text-align: right; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: top; }
        th { width: 32%; text-align: left; background: #f8fafc; }
        .multiline { white-space: pre-wrap; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 18px; }
        .signature { min-height: 105px; border: 1px solid #94a3b8; padding: 9px; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
<header>
    <div><h1>{{ $record['project_name'] }}</h1><div>สำนักคอมพิวเตอร์ มหาวิทยาลัยศรีนครินทรวิโรฒ</div></div>
    <div class="meta"><strong>{{ $record['form_type_code'] }}</strong><br>{{ $record['number'] }}</div>
</header>

<h2>ข้อมูลส่วนงานและผู้ประสานงาน</h2>
<table>
    <tr><th>ส่วนงาน</th><td>{{ $record['unit'] }}</td></tr>
    @if(filled($record['subunit'] ?? null))<tr><th>หน่วยงานย่อย</th><td>{{ $record['subunit'] }}</td></tr>@endif
    <tr><th>ชื่อ-นามสกุล</th><td>{{ $record['contact_name'] }}</td></tr>
    <tr><th>ตำแหน่ง</th><td>{{ $record['contact_position'] ?: '—' }}</td></tr>
    <tr><th>E-mail</th><td>{{ $record['contact_email'] }}</td></tr>
    <tr><th>โทรศัพท์</th><td>{{ $record['contact_phone'] }}</td></tr>
</table>

<h2>รายละเอียดคำร้อง</h2>
<table>
@switch($record['form_type_code'])
    @case('CC-CN-02')
        <tr><th>วัตถุประสงค์</th><td class="multiline">{{ $record['purpose'] }}</td></tr>
        <tr><th>จำนวนบัญชี</th><td>{{ $record['account_count'] }} ราย</td></tr>
        <tr><th>ระยะเวลา</th><td>{{ $record['service_starts_on'] }} ถึง {{ $record['service_ends_on'] }}</td></tr>
        @break
    @case('CC-CN-03')
        <tr><th>วัตถุประสงค์</th><td class="multiline">{{ $record['purpose'] }}</td></tr>
        <tr><th>Group mail</th><td>{{ $record['group_mail_local_part'] }}@g.swu.ac.th</td></tr>
        <tr><th>ระยะเวลา</th><td>{{ $record['service_starts_on'] }} ถึง {{ $record['service_ends_on'] ?: 'ไม่มีกำหนด' }}</td></tr>
        @break
    @case('CC-CN-04')
        <tr><th>ประเภท</th><td>{{ ['RENAME' => 'เปลี่ยนชื่อ', 'CHANGE_ADMIN' => 'เปลี่ยนผู้ดูแล', 'CANCEL' => 'ยกเลิก'][$record['change_type']] ?? $record['change_type'] }}</td></tr>
        <tr><th>Group mail ปัจจุบัน</th><td>{{ $record['current_group_mail'] }}@g.swu.ac.th</td></tr>
        @if($record['new_group_mail'])<tr><th>Group mail ใหม่</th><td>{{ $record['new_group_mail'] }}@g.swu.ac.th</td></tr>@endif
        <tr><th>เหตุผล</th><td class="multiline">{{ $record['reason'] }}</td></tr>
        @break
    @case('CC-CN-05')
        <tr><th>รูปแบบรายการ</th><td>{{ $record['item_mode'] === 'BATCH' ? 'หลายรายการ - แนบไฟล์' : '1 รายการ - กรอกในแบบฟอร์ม' }}</td></tr>
        <tr><th>ประเภทอุปกรณ์</th><td>{{ $record['purpose_code'] }} {{ $record['purpose_other'] ?? '' }}</td></tr>
        @if($record['item_mode'] === 'SINGLE')<tr><th>ยี่ห้อ / MAC Address</th><td>{{ $record['device_brand'] }} / {{ $record['mac_address'] }}</td></tr><tr><th>สถานที่ตั้ง</th><td>{{ $record['location'] }}</td></tr>@endif
        @break
    @case('CC-CN-06')
        <tr><th>วัตถุประสงค์</th><td class="multiline">{{ $record['purpose'] }}</td></tr>
        <tr><th>จำนวนรายการ</th><td>{{ $record['item_count'] }} รายการ ({{ $record['item_mode'] === 'BATCH' ? 'แนบไฟล์' : 'กรอกในแบบฟอร์ม' }})</td></tr>
        @if($record['item_mode'] === 'SINGLE')<tr><th>ยี่ห้อ / MAC Address</th><td>{{ $record['server_brand'] }} / {{ $record['mac_address'] }}</td></tr><tr><th>สถานที่ตั้ง</th><td>{{ $record['location'] }}</td></tr><tr><th>Domain</th><td>{{ $record['domain_url'] ?: '—' }}</td></tr><tr><th>Public IP / Port</th><td>{{ $record['public_ip_required'] ? 'ต้องการ' : 'ไม่ต้องการ' }} / TCP {{ $record['tcp_port'] ?: '—' }}, UDP {{ $record['udp_port'] ?: '—' }}</td></tr>@endif
        @break
@endswitch
    @if(filled($record['execution_detail'] ?? null))<tr><th>ผลการดำเนินการ</th><td class="multiline">{{ $record['execution_detail'] }}</td></tr>@endif
    @if(filled($record['assigned_ip_address'] ?? null))<tr><th>IP Address ที่จัดสรร</th><td>{{ $record['assigned_ip_address'] }}</td></tr>@endif
</table>

<div class="signatures">
    <div class="signature"><strong>ผู้ประสานงาน</strong><br><br>{{ $record['contact_name'] }}<br><span class="muted">วันที่ส่งคำร้อง {{ $record['submitted_at'] }}</span></div>
    <div class="signature"><strong>ผู้รับรอง</strong><br><br>{{ $record['dean_name'] }}<br>{{ $record['dean_position'] }}<br><span class="muted">{{ $record['dean_decision'] === 'APPROVED' ? 'รับรองแล้ว '.$record['dean_decided_date'] : 'รอการรับรอง' }}</span></div>
</div>
</body>
</html>
