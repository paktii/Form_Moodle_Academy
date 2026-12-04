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
    $pdfTitle = $requestCode !== '' ? "CC-CN-02_{$requestCode}.pdf" : 'CC-CN-02.pdf';
    $text = fn (string $key, string $fallback = '') => filled($record[$key] ?? null) ? (string) $record[$key] : $fallback;
    $thaiDate = function ($date): string {
        if (blank($date)) return '';
        $parsed = \Carbon\Carbon::parse($date)->locale('th');
        return $parsed->translatedFormat('j F').' '.($parsed->year + 543);
    };
    $contactName = $text('contact_name', trim($text('contact_first').' '.$text('contact_last')));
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
<main class="account-document">
    <table class="account-header" cellpadding="0" cellspacing="0">
        <tr>
            <td class="account-header__logo" width="65" valign="middle"><img src="{{ $documentLogo }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ"></td>
            <td class="account-header__title">
                <h1>บริการขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)</h1>
            </td>
        </tr>
    </table>

    <section class="account-fields">
        <div class="account-field"><span>ชื่อส่วนงาน</span><b>{{ collect([$record['unit'] ?? null, $record['subunit'] ?? null])->filter()->implode(' / ') }}</b></div>
        <div class="account-field account-field--multiline"><span>วัตถุประสงค์การขอใช้งาน</span><b>{{ $text('purpose') }}</b></div>
        <div class="account-field"><span>ผู้ประสานงาน ชื่อ-นามสกุล</span><b>{{ $contactName }}</b></div>
        <div class="account-field"><span>E-mail</span><b>{{ $text('contact_email') }}</b></div>
        <div class="account-field"><span>โทรศัพท์</span><b>{{ $text('contact_phone') }}</b></div>
        <div class="account-field"><span>จำนวนบัญชีผู้ใช้งาน</span><b>{{ $text('account_count') }} ราย</b></div>
        <div class="account-field account-field--split"><span>ระยะเวลาการใช้งาน</span><span>เริ่มต้น</span><b>{{ $thaiDate($record['service_starts_on'] ?? null) }}</b><span>สิ้นสุด</span><b>{{ $thaiDate($record['service_ends_on'] ?? null) }}</b></div>
    </section>

    <section class="account-certification">
        <h2>คำรับรอง</h2>
        <p>ข้าพเจ้าขอรับรองว่าจะแจ้งให้ผู้รับบัญชีผู้ใช้งานอินเทอร์เน็ตปฏิบัติตามกฏระเบียบ คำแนะนำ และประกาศต่าง ๆ เกี่ยวกับการใช้บริการเครือข่ายบัวศรี ซึ่งสำนักคอมพิวเตอร์กำหนดไว้และที่จะประกาศเพิ่มเติมในอนาคต ดังนี้</p>
        <ol>
            <li>ไม่ยอมให้ผู้อื่นมาร่วมใช้บัญชีผู้ใช้งานอินเทอร์เน็ตที่ได้รับจากสำนักคอมพิวเตอร์</li>
            <li>ไม่ใช้บริการนี้ไปในทางเสื่อมเสีย หรือทำให้ผู้อื่นถูกละเมิดหรือได้รับความเดือดร้อน</li>
            <li>ไม่ใช้บริการนี้เพื่อผลประโยชน์ทางการค้าทั้งเพื่อตนเอง หรือเพื่อบุคคลอื่นใดทั้งสิ้น</li>
            <li>รับผิดชอบในข้อความใดๆ ที่เขียนออกไปในที่ “สาธารณะ” เป็นการส่วนตัวโดยไม่เกี่ยวข้องกับสำนักคอมพิวเตอร์และมหาวิทยาลัย</li>
        </ol>
        <p>ผู้รับบัญชีผู้ใช้งานอินเทอร์เน็ตต้องรับผิดชอบในการใช้งานเครือข่ายบัวศรีของมหาวิทยาลัย เมื่อตรวจสอบพบความเสียหายมาจากบัญชีผู้ใช้งานอินเทอร์เน็ตที่ได้รับ</p>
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

    <section class="account-staff">
        <h2>สำนักคอมพิวเตอร์</h2>
        <div class="account-staff__section"><strong>สำหรับเจ้าหน้าที่รับเอกสาร</strong><p class="account-staff__line"><b>ลงชื่อ</b><span>{{ $officerReviewed ? $text('officer_name') : '' }}</span><b>วันที่รับเอกสาร</b><span>{{ $officerReviewed ? $text('officer_reviewed_at') : '' }}</span></p></div>
        <div class="account-staff__section">
            <strong>สำหรับผู้พิจารณา</strong>
            <p class="account-staff__decisions"><span><span class="document-checkbox {{ $officerPassed ? 'is-checked' : '' }}"></span>อนุมัติ</span><span><span class="document-checkbox {{ $officerRejected ? 'is-checked' : '' }}"></span>ไม่อนุมัติ</span></p>
            @if($officerRejected)<p class="account-staff__result"><b>เหตุผล</b><span>{{ $text('reason') }}</span></p>@endif
            <p class="account-staff__line"><b>ลงชื่อ</b><span>{{ $officerReviewed ? $text('officer_name') : '' }}</span><b>วันที่พิจารณา</b><span>{{ $officerReviewed ? $text('officer_reviewed_at') : '' }}</span></p>
        </div>
        <div class="account-staff__section"><strong>สำหรับเจ้าหน้าที่ดำเนินการ</strong><p class="account-staff__result"><b>ผลการดำเนินการ</b><span>{{ $text('execution_detail') }}</span></p><p class="account-staff__line"><b>ลงชื่อ</b><span>{{ $officerPassed ? $text('officer_name') : '' }}</span><b>วันที่ดำเนินการ</b><span>{{ $officerPassed ? $text('officer_reviewed_at') : '' }}</span></p></div>
    </section>

</main>
</body>
</html>
