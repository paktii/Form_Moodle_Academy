<x-portal-layout title="เข้าสู่ระบบ SWU Academy" tab-title="Sign In" :login="true">
    <main class="login-card">
        <section class="login-visual">
            <img src="{{ asset('img/SWU_Logo_TH_Color.png') }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ" class="login-visual__logo">
            <div class="login-visual__info">
                <p class="login-visual__title">แบบฟอร์มขอรับบริการด้านไอทีออนไลน์ (สำนักคอมพิวเตอร์)</p>
                <p class="login-visual__steps-heading">ขั้นตอนการขอรับบริการ</p>
                <ol class="login-visual__steps">
                    <li><strong>เข้าสู่ระบบ</strong> ด้วยบัวศรีไอดี (Buasri ID) หรือบัญชี GAFE (@g.swu.ac.th)</li>
                    <li><strong>เลือกแบบฟอร์ม</strong> บริการด้านไอทีที่ต้องการขอรับบริการ</li>
                    <li><strong>กรอกข้อมูล</strong> ศึกษารายละเอียดและระบุข้อมูลในแบบฟอร์มให้ครบถ้วน</li>
                    <li><strong>รอการรับรอง</strong> ผู้บังคับบัญชาของส่วนงานพิจารณาและรับรองคำขอ</li>
                    <li><strong>ดำเนินการและแจ้งผล</strong> สำนักคอมพิวเตอร์ดำเนินการตามคำขอและแจ้งผลกลับทางอีเมล</li>
                </ol>
            </div>
        </section>
        <section class="login-content">
            <h1>เข้าสู่ระบบ</h1>

            <form action="{{ route('login.enter') }}" method="post" class="login-form">
                @csrf
                <label class="form-label" for="buasri-id">Buasri ID<input id="buasri-id" name="buasri_id" value="{{ old('buasri_id') }}" class="form-field" placeholder="Buasri ID" autocomplete="username" required></label>
                <label class="form-label" for="password">Password<input id="password" name="password" class="form-field" type="password" placeholder="Password" autocomplete="current-password" required></label>
                @error('buasri_id')<p class="login-error">{{ $message }}</p>@enderror
                <button type="submit" class="login-submit">เข้าสู่ระบบ</button>
            </form>

            <div class="login-divider" aria-hidden="true"><span>หรือ</span></div>

            <div class="login-google-section">
                @error('auth')<p class="login-error">{{ $message }}</p>@enderror
                <a href="{{ route('auth.google.redirect') }}" class="google-login-button">
                    <svg aria-hidden="true" viewBox="0 0 24 24" class="google-login-button__icon">
                        <path fill="#4285F4" d="M21.6 12.23c0-.71-.06-1.4-.18-2.06H12v3.9h5.38a4.6 4.6 0 0 1-2 3.02v2.53h3.24c1.9-1.75 2.98-4.32 2.98-7.39Z"/>
                        <path fill="#34A853" d="M12 22c2.7 0 4.97-.9 6.62-2.38l-3.24-2.53c-.9.6-2.05.96-3.38.96-2.61 0-4.82-1.76-5.61-4.13H3.04v2.61A10 10 0 0 0 12 22Z"/>
                        <path fill="#FBBC05" d="M6.39 13.92A6.02 6.02 0 0 1 6.07 12c0-.67.12-1.32.32-1.92V7.47H3.04A10 10 0 0 0 2 12c0 1.61.39 3.14 1.04 4.53l3.35-2.61Z"/>
                        <path fill="#EA4335" d="M12 5.95c1.47 0 2.79.5 3.83 1.5L18.7 4.6A9.64 9.64 0 0 0 12 2a10 10 0 0 0-8.96 5.47l3.35 2.61C7.18 7.71 9.39 5.95 12 5.95Z"/>
                    </svg>
                    เข้าสู่ระบบด้วย Google
                </a>
            </div>
        </section>
    </main>
</x-portal-layout>
