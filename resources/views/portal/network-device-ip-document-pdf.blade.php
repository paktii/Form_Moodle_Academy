@php
    $regularFont = 'data:font/truetype;base64,'.base64_encode(file_get_contents(resource_path('fonts/Sarabun-Regular.ttf')));
    $boldFont = 'data:font/truetype;base64,'.base64_encode(file_get_contents(resource_path('fonts/Sarabun-Bold.ttf')));
    $pdfCss = file_get_contents(resource_path('css/pages/network-account-document-pdf.css'));
    $pdfCss = str_replace(
        ['../../fonts/Sarabun-Regular.ttf', '../../fonts/Sarabun-Bold.ttf'],
        [$regularFont, $boldFont],
        $pdfCss
    );
    $documentLogo = 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('img/logo-pdf.jpg')));
    $requestNumber = (string) ($record['request_no'] ?? $record['number'] ?? '');
    $requestCode = \Illuminate\Support\Str::afterLast($requestNumber, '-');
    $isServerRequest = ($record['form_type_code'] ?? null) === 'CC-CN-06';
    $formCode = $isServerRequest ? 'CC-CN-06' : 'CC-CN-05';
    $listLabel = $isServerRequest ? 'รายการเครื่องแม่ข่าย' : 'รายการอุปกรณ์';
    $pdfTitle = $requestCode !== '' ? "{$formCode}_{$requestCode}.pdf" : "{$formCode}.pdf";
    $text = fn (string $key, string $fallback = '') => filled($record[$key] ?? null) ? (string) $record[$key] : $fallback;
    $thaiDate = function ($date): string {
        if (blank($date)) return '';
        $parsed = \Carbon\Carbon::parse($date)->locale('th');
        return $parsed->translatedFormat('j F').' '.($parsed->year + 543);
    };
    $contactName = $text('contact_name', trim($text('contact_first').' '.$text('contact_last')));
    $deviceTypes = [
        'SWITCH' => 'Switch',
        'PRINTER' => 'Printer',
        'CCTV' => 'CCTV',
        'FINGER_SCANNER' => 'เครื่องสแกนนิ้ว',
        'PROJECTOR' => 'Projector',
        'UPS' => 'UPS',
        'OTHER' => $text('purpose_other', 'อื่น ๆ'),
    ];
    $deviceType = $deviceTypes[$record['purpose_code'] ?? ''] ?? $text('purpose_code');
    $isSingleItem = ($record['item_mode'] ?? null) === 'SINGLE';
    $bypassIpass = (bool) ($record['bypass_ipass_required'] ?? false);
    $publicIp = (bool) ($record['public_ip_required'] ?? false);
    $deanApproved = ($record['dean_decision'] ?? null) === 'APPROVED';
    $officerPassed = ($record['officer_decision'] ?? null) === 'APPROVED';
    $officerRejected = ($record['officer_decision'] ?? null) === 'REJECTED';
    $officerReviewed = $officerPassed || $officerRejected;
@endphp
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>{{ $pdfTitle }}</title>
    <style>{!! $pdfCss !!}</style>
</head>
<body>
<main @class(['account-document', 'account-document--device-ip', 'account-document--server-ip' => $isServerRequest])>
    <table class="account-header" cellpadding="0" cellspacing="0">
        <tr>
            <td class="account-header__logo" width="65" valign="middle"><img src="{{ $documentLogo }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ"></td>
            <td class="account-header__title"><h1>{{ $isServerRequest ? 'บริการขอ IP Address สำหรับเครื่องคอมพิวเตอร์แม่ข่าย' : 'บริการขอ IP Address สำหรับอุปกรณ์ไอที' }}</h1></td>
        </tr>
    </table>

    <section class="account-fields">
        <div class="account-field"><span>ชื่อส่วนงาน</span><b>{{ collect([$record['unit'] ?? null, $record['subunit'] ?? null])->filter()->implode(' / ') }}</b></div>
        @if($isServerRequest)
            <div class="account-field account-field--multiline"><span>วัตถุประสงค์</span><b>{{ $text('purpose') }}</b></div>
        @endif
        <div class="account-field"><span>รูปแบบรายการ</span><b>{{ $isSingleItem ? '1 รายการ - กรอกข้อมูลในแบบฟอร์ม' : 'มากกว่า 1 รายการ - แนบไฟล์'.$listLabel }}</b></div>
        @if($isSingleItem && ! $isServerRequest)
            <div class="account-field"><span>ประเภทอุปกรณ์</span><b>{{ $deviceType }}</b></div>
            <div class="account-field"><span>ยี่ห้ออุปกรณ์</span><b>{{ $text('device_brand') }}</b></div>
            <div class="account-field"><span>MAC Address</span><b>{{ $text('mac_address') }}</b></div>
            <div class="account-field"><span>สถานที่ตั้ง อาคาร/ชั้น/ห้อง</span><b>{{ $text('location') }}</b></div>
        @endif
        <div class="account-field"><span>ผู้ประสานงาน ชื่อ-นามสกุล</span><b>{{ $contactName }}</b></div>
        <div class="account-field"><span>ตำแหน่ง</span><b>{{ $text('contact_position') }}</b></div>
        <div class="account-field"><span>E-mail</span><b>{{ $text('contact_email') }}</b></div>
        <div class="account-field"><span>โทรศัพท์</span><b>{{ $text('contact_phone') }}</b></div>
        @if($isSingleItem && $isServerRequest)
            <section class="server-pdf-details" aria-labelledby="server-pdf-title">
                <h2 id="server-pdf-title">เครื่องคอมพิวเตอร์แม่ข่าย 1 รายการ</h2>
                <div class="server-pdf-details__body">
                    <div class="account-field server-pdf-details__identity">
                        <span>ยี่ห้อเครื่องคอมพิวเตอร์แม่ข่าย</span><b>{{ $text('server_brand') }}</b>
                        <span>MAC Address</span><b>{{ $text('mac_address') }}</b>
                    </div>
                    <div class="account-field"><span>สถานที่ตั้ง (อาคาร / ชั้น / ห้อง)</span><b>{{ $text('location') }}</b></div>
                    <div class="server-pdf-details__options">
                        <span>ใช้งานอินเทอร์เน็ต<br>โดยไม่ต้อง login I-Pass</span>
                        <div class="server-pdf-details__choices server-pdf-details__choices--ipass">
                            <div class="server-pdf-details__choice-row">
                                <span><span class="document-checkbox {{ $bypassIpass ? 'is-checked' : '' }}"></span>ต้องการ (ระบุเหตุผล)</span>
                                <span><span class="document-checkbox {{ ! $bypassIpass ? 'is-checked' : '' }}"></span>ไม่ต้องการ</span>
                            </div>
                            <div class="server-pdf-details__line">{{ $bypassIpass ? $text('bypass_ipass_reason') : '' }}</div>
                        </div>
                    </div>
                    <div class="account-field"><span>ขอชื่อ domain (URL) (ถ้ามี)</span><b>{{ $text('domain_url') }}</b></div>
                    <div class="server-pdf-details__options">
                        <span>Public IP เพื่อเข้าถึงจากภายนอก</span>
                        <div class="server-pdf-details__choices">
                            <div><span class="document-checkbox {{ $publicIp ? 'is-checked' : '' }}"></span>ต้องการ (ระบุ Port ที่ต้องการเข้าถึง)</div>
                            <div class="server-pdf-details__port">
                                <span><span class="document-checkbox server-pdf-details__box {{ $publicIp && $text('tcp_port') !== '' ? 'is-checked' : '' }}"></span>Standard TCP Port</span>
                                <span>ระบุหมายเลข port</span><span class="server-pdf-details__line">{{ $publicIp ? $text('tcp_port') : '' }}</span>
                            </div>
                            <div class="server-pdf-details__port">
                                <span><span class="document-checkbox server-pdf-details__box {{ $publicIp && $text('udp_port') !== '' ? 'is-checked' : '' }}"></span>Standard UDP Port</span>
                                <span>ระบุหมายเลข port</span><span class="server-pdf-details__line">{{ $publicIp ? $text('udp_port') : '' }}</span>
                            </div>
                            <div><span class="document-checkbox {{ ! $publicIp ? 'is-checked' : '' }}"></span>ไม่ต้องการ</div>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </section>

    <section class="account-signatures">
        <div>
            <h2>สำหรับผู้ประสานงาน</h2>
            <p>ลงชื่อ <span>{{ $contactName }}</span></p>
            <p>ตำแหน่ง <span>{{ $text('contact_position') }}</span></p>
            <p>วันที่ <span>{{ $thaiDate($record['submitted_at'] ?? now()) }}</span></p>
        </div>
        <div>
            <h2>สำหรับผู้รับรอง คณบดี/ผู้อำนวยการ</h2>
            <p>ลงชื่อ <span>{{ $deanApproved ? $text('dean_name') : '' }}</span></p>
            <p>ตำแหน่ง <span>{{ $deanApproved ? $text('dean_position') : '' }}</span></p>
            <p>วันที่ <span>{{ $deanApproved ? $text('dean_decided_date') : '' }}</span></p>
        </div>
    </section>

    @if($isServerRequest)<div class="account-staff-page-block">@endif
    <section class="account-staff">
        <h2>สำนักคอมพิวเตอร์</h2>
        <div class="account-staff__section"><strong>สำหรับเจ้าหน้าที่รับเอกสาร</strong><p class="account-staff__line"><b>ลงชื่อ</b><span>{{ $officerReviewed ? $text('officer_name') : '' }}</span><b>วันที่รับเอกสาร</b><span>{{ $officerReviewed ? $text('officer_reviewed_at') : '' }}</span></p></div>
        <div class="account-staff__section">
            <strong>สำหรับผู้พิจารณา</strong>
            <p class="account-staff__decisions"><span><span class="document-checkbox {{ $officerPassed ? 'is-checked' : '' }}"></span>อนุมัติ</span><span><span class="document-checkbox {{ $officerRejected ? 'is-checked' : '' }}"></span>ไม่อนุมัติ</span></p>
            @if($officerRejected)<p class="account-staff__result"><b>เหตุผล</b><span>{{ $text('reason') }}</span></p>@endif
            <p class="account-staff__line"><b>ลงชื่อ</b><span>{{ $officerReviewed ? $text('officer_name') : '' }}</span><b>วันที่พิจารณา</b><span>{{ $officerReviewed ? $text('officer_reviewed_at') : '' }}</span></p>
        </div>
        <div class="account-staff__section">
            <strong>สำหรับเจ้าหน้าที่ดำเนินการ</strong>
            @if($isServerRequest && $isSingleItem)
                <p class="account-staff__result account-staff__result--assigned-ip"><b>IP Address ที่จัดสรร</b><span>{{ $officerPassed ? $text('assigned_ip_address') : '' }}</span></p>
            @endif
            <p class="account-staff__result"><b>ผลการดำเนินการ</b><span>{{ $text('execution_detail') }}</span></p>
            <p class="account-staff__line"><b>ลงชื่อ</b><span>{{ $officerPassed ? $text('officer_name') : '' }}</span><b>วันที่ดำเนินการ</b><span>{{ $officerPassed ? $text('officer_reviewed_at') : '' }}</span></p>
        </div>
    </section>
    @if($isServerRequest)</div>@endif
</main>
</body>
</html>
