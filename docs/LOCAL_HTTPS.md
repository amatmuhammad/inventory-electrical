# Passkey di Lingkungan Lokal (HTTPS)

Passkey/WebAuthn hanya berjalan pada **secure context**. Browser memblokir
`navigator.credentials` pada `http://inventory-electrical.test`, jadi login
passkey tidak tersedia meskipun kode aplikasi benar. Login email/password tetap
bisa dipakai; pengaturan HTTPS ini diperlukan bila ingin memakai passkey.

Gunakan salah satu dari dua cara berikut.

## Opsi 1 — HTTPS Laragon (disarankan untuk `.test`)

Langkah ini membuat sertifikat lokal untuk `inventory-electrical.test` dan
mengaktifkan virtual host HTTPS di Laragon/Apache.

1. Buat CA dan sertifikat server (contoh memakai OpenSSL bawaan Laragon):

   ```powershell
   $ssl = 'C:\laragon\etc\ssl\inventory-electrical.test'
   $openssl = 'C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\bin\openssl.exe'
   $env:OPENSSL_CONF = 'C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\conf\openssl.cnf'
   New-Item -ItemType Directory -Force -Path $ssl | Out-Null
   Set-Location $ssl

   & $openssl genrsa -out ca.key 2048
   & $openssl req -x509 -new -nodes -key ca.key -sha256 -days 3650 -out ca.crt -subj '/CN=Inventory Electrical Local CA'
   & $openssl genrsa -out server.key 2048
   & $openssl req -new -key server.key -out server.csr -subj '/CN=inventory-electrical.test'

   @'
   basicConstraints=CA:FALSE
   keyUsage=digitalSignature,keyEncipherment
   extendedKeyUsage=serverAuth
   subjectAltName=DNS:inventory-electrical.test,DNS:*.inventory-electrical.test
   '@ | Set-Content -Encoding ascii server.ext

   & $openssl x509 -req -in server.csr -CA ca.crt -CAkey ca.key -CAcreateserial -out server.crt -days 3650 -sha256 -extfile server.ext
   ```

2. Percayai CA lokal untuk user Windows saat ini:

   ```powershell
   certutil.exe -user -addstore -f Root 'C:\laragon\etc\ssl\inventory-electrical.test\ca.crt'
   ```

3. Buat virtual host HTTPS:

   ```apache
   <VirtualHost *:443>
       DocumentRoot "C:/laragon/www/inventory-electrical/public"
       ServerName inventory-electrical.test
       ServerAlias *.inventory-electrical.test

       SSLEngine on
       SSLCertificateFile "C:/laragon/etc/ssl/inventory-electrical.test/server.crt"
       SSLCertificateKeyFile "C:/laragon/etc/ssl/inventory-electrical.test/server.key"

       <Directory "C:/laragon/www/inventory-electrical/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   Simpan sebagai
   `C:\laragon\etc\apache2\sites-enabled\zzz-inventory-electrical-ssl.conf`.

4. Atur `.env`:

   ```env
   APP_URL=https://inventory-electrical.test
   PASSKEYS_RELYING_PARTY_ID=inventory-electrical.test
   PASSKEYS_ALLOWED_ORIGINS=https://inventory-electrical.test
   ```

5. Tes konfigurasi Apache, lalu restart Apache/Laragon:

   ```powershell
   & 'C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\bin\httpd.exe' -t
   ```

   Buka `https://inventory-electrical.test/login`.

6. Buat link pendaftaran passkey pertama:

   ```powershell
   php artisan config:clear
   php artisan passkeys:enroll-link admin@e-inventory.local
   ```

   Buka link yang dihasilkan di browser, daftarkan passkey, lalu login.

## Opsi 2 — localhost

Jika tidak ingin mengatur HTTPS, jalankan server Laravel dan buka versi
`localhost`:

```powershell
php artisan serve --host=localhost --port=8000
```

Set `.env` menjadi:

```env
APP_URL=http://localhost:8000
```

Lalu buka `http://localhost:8000/login`. Browser menganggap `localhost`
sebagai secure context, sehingga passkey tetap bisa dipakai.

## Catatan

- Jangan gunakan `http://inventory-electrical.test` untuk passkey.
- Sertifikat dan private key lokal tidak boleh di-commit ke repository.
- Di production, `APP_URL` wajib `https://...` dan `PASSKEYS_ALLOWED_ORIGINS`
  harus sama dengan origin yang dibuka pengguna.
