<label class="check-row">
    <input type="checkbox" name="pdp_consent" value="1" required @checked(old('pdp_consent')) />
    <span class="muted">
        Saya menyetujui pemrosesan data pribadi sesuai <strong>Kebijakan Privasi dan UU PDP</strong>.
        Waktu persetujuan dicatat pada akun saya.
    </span>
</label>
@error('pdp_consent')<span class="field__error">{{ $message }}</span>@enderror
