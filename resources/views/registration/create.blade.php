@extends('layouts.app')

@section('title', 'Pendaftaran Murid Baru')

@section('content')
@if(session('status'))<div class="parent-register-toast" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
@php($occupationOptions = ['Mengurus rumah tangga', 'Tidak bekerja', 'PNS / ASN', 'TNI', 'Polri', 'Pegawai BUMN / BUMD', 'Karyawan swasta', 'Wiraswasta / pengusaha', 'Petani / pekebun', 'Nelayan', 'Buruh harian', 'Guru / dosen', 'Tenaga kesehatan', 'Pedagang', 'Sopir / pengemudi', 'Pekerja jasa / profesional', 'Pekerja lepas', 'Pekerja migran Indonesia', 'Pensiunan', 'Pelajar / mahasiswa', 'Lainnya'])
@php($answerLabels = [1 => 'Belum Bisa', 2 => 'Mulai Bisa', 3 => 'Sudah Bisa'])
<section class="registration-intro">
    <p class="eyebrow"><span class="eyebrow-dot"></span>Pendaftaran murid baru</p>
    <h1>Isi Data Anak dan Screening</h1>
    <p>Lengkapi data diri anak terlebih dahulu, lalu jawab 20 soal screening dalam enam langkah singkat. Hasil rekomendasi langsung muncul setelah dikirim.</p>
</section>
<div class="parent-account-context"><span class="account-context-icon" aria-hidden="true">✓</span><span>Anda masuk sebagai <strong>{{ $parentAccount->nama }}</strong><small>No. HP / WA diambil dari akun. Data keluarga dan alamat pendaftaran sebelumnya terisi otomatis.</small></span><a href="{{ route('parent.dashboard') }}">Kembali ke akun</a></div>
<div class="registration-progress" role="group" aria-label="Tahapan pendaftaran" data-wizard-progress>
    <div class="progress-step is-active" data-wizard-indicator="1" aria-current="step"><span>01</span>Data diri anak</div>
    <div class="progress-step" data-wizard-indicator="2"><span>02</span>20 soal screening</div>
</div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<noscript><style>[data-region-selects]{display:none!important}</style></noscript>
@php($initialWizardStep = $resumeApplicant || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'jawaban.')) ? 2 : 1)
<form class="registration-form registration-wizard material-form" method="post" action="{{ route('registration.store') }}" enctype="multipart/form-data" data-registration-wizard data-loading-form data-initial-step="{{ $initialWizardStep }}" data-questionnaire-key="tkphm-questionnaire-v1-{{ $questionnaireDraftKey }}">
    @csrf
    @if($resumeApplicant)<input type="hidden" name="pendaftar_id" value="{{ $resumeApplicant->id }}">@endif
    <div class="registration-wizard-page is-current" data-wizard-step="1">
    <section class="panel registration-section reveal" id="registration-student"><h2 tabindex="-1">Data calon siswa</h2><div class="form-grid">
        <div class="field"><label for="nama_anak">Nama lengkap anak</label><div class="material-input-wrap"><span class="material-input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg></span><input id="nama_anak" name="nama_anak" value="{{ old('nama_anak', $resumeApplicant->nama_anak ?? '') }}" maxlength="150" data-capitalize="words" autocapitalize="words" required></div>@error('nama_anak')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="nik">NIK anak</label><input id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required>@error('nik')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="tempat_lahir">Tempat lahir</label><input id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $resumeApplicant->tempat_lahir ?? '') }}" data-capitalize="words" autocapitalize="words" required>@error('tempat_lahir')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="tanggal_lahir">Tanggal lahir</label><input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $resumeApplicant->tanggal_lahir ?? '') }}" required>@error('tanggal_lahir')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="jenis_kelamin">Jenis kelamin</label><select id="jenis_kelamin" name="jenis_kelamin" required><option value="">Pilih</option><option value="L" @selected(old('jenis_kelamin', $resumeApplicant->jenis_kelamin ?? '')==='L')>Laki-laki</option><option value="P" @selected(old('jenis_kelamin', $resumeApplicant->jenis_kelamin ?? '')==='P')>Perempuan</option></select>@error('jenis_kelamin')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="agama_display">Agama</label><input id="agama_display" type="text" value="Islam" readonly aria-readonly="true"><input type="hidden" name="agama" value="Islam"></div>
        <div class="field full region-fields" data-region-form
             data-api-base="{{ url('/api/v1/regions') }}"
             data-old-province="{{ old('provinsi', $resumeApplicant->provinsi ?? $parentProfile->provinsi ?? '') }}"
             data-old-regency="{{ old('kabupaten_kota', $resumeApplicant->kabupaten_kota ?? $parentProfile->kabupaten_kota ?? '') }}"
             data-old-district="{{ old('kecamatan', $resumeApplicant->kecamatan ?? $parentProfile->kecamatan ?? '') }}"
             data-old-village="{{ old('kelurahan_desa', $resumeApplicant->kelurahan_desa ?? $parentProfile->kelurahan_desa ?? '') }}"
             data-old-postal="{{ old('kode_pos', $resumeApplicant->kode_pos ?? $parentProfile->kode_pos ?? '') }}">
            <div class="region-grid" data-region-selects>
                <div class="field"><label for="provinsi">Provinsi</label><select id="provinsi" name="provinsi" data-region-level="province" required disabled><option value="">Memuat daftar provinsi…</option></select>@error('provinsi')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="kabupaten_kota">Kabupaten/kota</label><select id="kabupaten_kota" name="kabupaten_kota" data-region-level="regency" required disabled><option value="">Pilih provinsi terlebih dahulu</option></select>@error('kabupaten_kota')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="kecamatan">Kecamatan</label><select id="kecamatan" name="kecamatan" data-region-level="district" required disabled><option value="">Pilih kabupaten/kota terlebih dahulu</option></select>@error('kecamatan')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="kelurahan_desa">Kelurahan/desa</label><select id="kelurahan_desa" name="kelurahan_desa" data-region-level="village" required disabled><option value="">Pilih kecamatan terlebih dahulu</option></select>@error('kelurahan_desa')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
                <div class="field"><label for="kode_pos">Kode pos</label><select id="kode_pos" name="kode_pos" data-region-level="postal" required disabled><option value="">Pilih kelurahan/desa terlebih dahulu</option></select>@error('kode_pos')<small class="parent-field-error">{{ $message }}</small>@enderror<small class="parent-field-hint">Pilih kode pos dari daftar setelah memilih kelurahan/desa.</small></div>
            </div>
            <div class="region-grid region-fallback" data-region-fallback hidden>
                <p class="region-fallback-notice" data-region-fallback-notice role="status">Daftar wilayah otomatis sedang tidak tersedia. Silakan isi alamat secara manual.</p>
                <div class="field"><label for="provinsi_manual">Provinsi</label><input id="provinsi_manual" data-fallback-name="provinsi" data-capitalize="words" autocapitalize="words" value="{{ old('provinsi') }}" disabled></div>
                <div class="field"><label for="kabupaten_kota_manual">Kabupaten/kota</label><input id="kabupaten_kota_manual" data-fallback-name="kabupaten_kota" data-capitalize="words" autocapitalize="words" value="{{ old('kabupaten_kota') }}" disabled></div>
                <div class="field"><label for="kecamatan_manual">Kecamatan</label><input id="kecamatan_manual" data-fallback-name="kecamatan" data-capitalize="words" autocapitalize="words" value="{{ old('kecamatan') }}" disabled></div>
                <div class="field"><label for="kelurahan_desa_manual">Kelurahan/desa</label><input id="kelurahan_desa_manual" data-fallback-name="kelurahan_desa" data-capitalize="words" autocapitalize="words" value="{{ old('kelurahan_desa') }}" disabled></div>
                <div class="field"><label for="kode_pos_manual">Kode pos</label><select id="kode_pos_manual" data-fallback-name="kode_pos" disabled><option value="">Pilih kelurahan/desa terlebih dahulu</option></select></div>
            </div>
            <noscript>
                <div class="region-grid">
                    <div class="field"><label for="provinsi_nojs">Provinsi</label><input id="provinsi_nojs" name="provinsi" value="{{ old('provinsi') }}" data-capitalize="words" autocapitalize="words" required></div>
                    <div class="field"><label for="kabupaten_kota_nojs">Kabupaten/kota</label><input id="kabupaten_kota_nojs" name="kabupaten_kota" value="{{ old('kabupaten_kota') }}" data-capitalize="words" autocapitalize="words" required></div>
                    <div class="field"><label for="kecamatan_nojs">Kecamatan</label><input id="kecamatan_nojs" name="kecamatan" value="{{ old('kecamatan') }}" data-capitalize="words" autocapitalize="words" required></div>
                    <div class="field"><label for="kelurahan_desa_nojs">Kelurahan/desa</label><input id="kelurahan_desa_nojs" name="kelurahan_desa" value="{{ old('kelurahan_desa') }}" data-capitalize="words" autocapitalize="words" required></div>
                    <div class="field"><label for="kode_pos_nojs">Kode pos</label><input id="kode_pos_nojs" name="kode_pos" value="{{ old('kode_pos') }}" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" required></div>
                </div>
            </noscript>
        </div>
        <div class="field full"><label for="alamat_anak">Alamat lengkap anak</label><textarea id="alamat_anak" name="alamat_anak" data-capitalize="words" autocapitalize="words" required>{{ old('alamat_anak', $resumeApplicant->alamat_anak ?? $parentProfile->alamat_anak ?? '') }}</textarea>@error('alamat_anak')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
    </div></section>
    <section class="panel registration-section reveal" id="registration-parent"><h2>Data orang tua</h2><div class="form-grid">
        <div class="field"><label for="nama_ayah">Nama ayah</label><div class="material-input-wrap"><span class="material-input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg></span><input id="nama_ayah" name="nama_ayah" value="{{ old('nama_ayah', $resumeApplicant->nama_ayah ?? $parentProfile->nama_ayah ?? '') }}" data-capitalize="words" autocapitalize="words"></div>@error('nama_ayah')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="pekerjaan_ayah">Pekerjaan ayah</label><select id="pekerjaan_ayah" name="pekerjaan_ayah"><option value="">Pilih pekerjaan</option>@if(old('pekerjaan_ayah', $resumeApplicant->pekerjaan_ayah ?? $parentProfile->pekerjaan_ayah ?? '') && !in_array(old('pekerjaan_ayah', $resumeApplicant->pekerjaan_ayah ?? $parentProfile->pekerjaan_ayah ?? ''), $occupationOptions, true))<option value="{{ old('pekerjaan_ayah', $resumeApplicant->pekerjaan_ayah ?? $parentProfile->pekerjaan_ayah ?? '') }}" selected>{{ old('pekerjaan_ayah', $resumeApplicant->pekerjaan_ayah ?? $parentProfile->pekerjaan_ayah ?? '') }} · pilihan sebelumnya</option>@endif @foreach($occupationOptions as $occupation)<option value="{{ $occupation }}" @selected(old('pekerjaan_ayah', $resumeApplicant->pekerjaan_ayah ?? $parentProfile->pekerjaan_ayah ?? '') === $occupation)>{{ $occupation }}</option>@endforeach</select>@error('pekerjaan_ayah')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="nama_ibu">Nama ibu</label><div class="material-input-wrap"><span class="material-input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg></span><input id="nama_ibu" name="nama_ibu" value="{{ old('nama_ibu', $resumeApplicant->nama_ibu ?? $parentProfile->nama_ibu ?? '') }}" data-capitalize="words" autocapitalize="words"></div>@error('nama_ibu')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="pekerjaan_ibu">Pekerjaan ibu</label><select id="pekerjaan_ibu" name="pekerjaan_ibu"><option value="">Pilih pekerjaan</option>@if(old('pekerjaan_ibu', $resumeApplicant->pekerjaan_ibu ?? $parentProfile->pekerjaan_ibu ?? '') && !in_array(old('pekerjaan_ibu', $resumeApplicant->pekerjaan_ibu ?? $parentProfile->pekerjaan_ibu ?? ''), $occupationOptions, true))<option value="{{ old('pekerjaan_ibu', $resumeApplicant->pekerjaan_ibu ?? $parentProfile->pekerjaan_ibu ?? '') }}" selected>{{ old('pekerjaan_ibu', $resumeApplicant->pekerjaan_ibu ?? $parentProfile->pekerjaan_ibu ?? '') }} · pilihan sebelumnya</option>@endif @foreach($occupationOptions as $occupation)<option value="{{ $occupation }}" @selected(old('pekerjaan_ibu', $resumeApplicant->pekerjaan_ibu ?? $parentProfile->pekerjaan_ibu ?? '') === $occupation)>{{ $occupation }}</option>@endforeach</select>@error('pekerjaan_ibu')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="nama_wali">Nama wali (jika ada)</label><div class="material-input-wrap"><span class="material-input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg></span><input id="nama_wali" name="nama_wali" value="{{ old('nama_wali', $resumeApplicant->nama_wali ?? $parentAccount->nama) }}" data-capitalize="words" autocapitalize="words"></div>@error('nama_wali')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
    </div></section>
    <section class="panel registration-section reveal" id="registration-documents"><h2>Dokumen pendaftaran</h2><div class="form-grid">
        <div class="field"><label for="berkas_akta">Akta kelahiran</label>@if($resumeApplicant?->dokumen_akta)<small class="parent-field-hint">Dokumen sudah tersimpan. Pilih file baru jika ingin mengganti.</small>@endif<input id="berkas_akta" type="file" name="berkas_akta" accept=".pdf,.jpg,.jpeg,.png" @required(! $resumeApplicant?->dokumen_akta)>@error('berkas_akta')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
        <div class="field"><label for="berkas_kk">Kartu keluarga</label>@if($resumeApplicant?->dokumen_kk)<small class="parent-field-hint">Dokumen sudah tersimpan. Pilih file baru jika ingin mengganti.</small>@endif<input id="berkas_kk" type="file" name="berkas_kk" accept=".pdf,.jpg,.jpeg,.png" @required(! $resumeApplicant?->dokumen_kk)>@error('berkas_kk')<small class="parent-field-error">{{ $message }}</small>@enderror</div>
    </div></section>
    <div class="wizard-actions wizard-actions-next"><button class="btn btn-primary" type="button" data-wizard-next>Lanjutkan ke kuesioner <span aria-hidden="true">→</span></button></div>
    </div>
    @if($questions->count() !== 20)
        <div class="registration-wizard-page" data-wizard-step="2">
            <section class="panel registration-section"><h2>{{ $questions->isEmpty() ? 'Kuesioner sedang disiapkan sekolah' : 'Kuesioner sedang diperbarui sekolah' }}</h2><p>Formulir dapat dilanjutkan setelah 20 pertanyaan tersedia. Silakan coba kembali nanti atau hubungi sekolah.</p></section>
        </div>
    @else
        <div class="questionnaire-stepper" data-questionnaire-progress hidden aria-live="polite">
            <div class="questionnaire-progress-track"><span data-questionnaire-progress-fill></span></div>
            <p><strong data-questionnaire-progress-label>Langkah 1 dari 6</strong><span data-questionnaire-aspect-label>Nilai agama dan moral</span></p>
            <div class="questionnaire-dots" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
        </div>
        @foreach($questions->groupBy('kode_aspek') as $aspectCode => $items)
            @php($aspect = $items->first()->aspek)
            <div class="registration-wizard-page questionnaire-page" data-wizard-step="{{ $loop->iteration + 1 }}" data-aspect-name="{{ $aspect }}">
                <section class="panel registration-section reveal" id="registration-screening-{{ $aspectCode }}">
                    <h2 tabindex="-1">{{ $aspectCode }} — {{ $aspect }}</h2>
                    <p class="muted">Pilih satu jawaban untuk setiap pernyataan berdasarkan pengamatan Anda.</p>
                    <div class="card-list">
                        @foreach($items as $question)
                            @php($questionNumber = (int) preg_replace('/\D+/', '', $question->kode))
                            <article class="question">
                                <p class="question-prompt" id="question-{{ $question->id }}"><span class="question-number">{{ $questionNumber }}.</span>{{ $question->pertanyaan }}</p>
                                <div class="question-options" role="radiogroup" aria-labelledby="question-{{ $question->id }}">
                                    @foreach($answerLabels as $value => $label)
                                        <label class="answer-option" for="answer-{{ $question->id }}-{{ $value }}">
                                            <input type="radio" id="answer-{{ $question->id }}-{{ $value }}" name="jawaban[{{ $question->id }}]" value="{{ $value }}" required @checked((string) old('jawaban.'.$question->id, $savedAnswers[$question->id] ?? '') === (string) $value)>
                                            <span class="answer-value">{{ $value }}</span>
                                            <span class="answer-label">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('jawaban.'.$question->id)<small class="parent-field-error">{{ $message }}</small>@enderror
                            </article>
                        @endforeach
                    </div>
                    <p class="question-step-error" data-step-error role="alert" hidden>Mohon lengkapi semua soal di aspek ini.</p>
                </section>
                <div class="wizard-actions wizard-actions-submit">
                    <button class="btn" type="button" data-wizard-back><span aria-hidden="true">←</span> Kembali</button>
                    @if(!$loop->last)
                        <button class="btn btn-primary" type="button" data-wizard-next>Selanjutnya <span aria-hidden="true">→</span></button>
                    @else
                        <button class="btn btn-primary" type="submit" data-loading-submit data-loading-label="Menyimpan pendaftaran..." {{ (!$registrationOpen && ! $resumeApplicant) ? 'disabled' : '' }}>Lihat Hasil <span aria-hidden="true">→</span></button>
                    @endif
                </div>
            </div>
        @endforeach
    @endif
</form>
@endsection
