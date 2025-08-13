<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GoogleCalendarCredential;

class GoogleCalendarCredentialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing credentials first
        GoogleCalendarCredential::truncate();

        // Create the Google Calendar credential
        GoogleCalendarCredential::create([
            'type' => 'service_account',
            'project_id' => 'study-abroad-467717',
            'private_key_id' => '1dadec0794d40b5fc14c58529ce808e39f996b2d',
            'private_key' => '-----BEGIN PRIVATE KEY-----
MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQCQ6nzSAEBrulI2
0cH+o5aSOBE0x9HCusM8yD8dXYEObCl10IBjXMrZFMAOaJBCclb5c6+DjOK/5Q/c
h/Sqomtyf/c6iH2aMw+UmaPU8b/ZB4v4ISBXogJQifCzkwYIRPyNyK0IWxCD1jNC
dEXNamo/OWn+4xSAdmhZ3KKHMzBTuKpRwN1286r3HSUYe44CF3QNE9ikV25W0Y9u
5nrYzCqlZPGJtVOMz+ii8uoMjV1b5s+eU/zgTDsfSvT3d0H/Ek3UFBUMs1trsKad
c4HKvqLPKT6ABGVmZwgmGpm2VRd9PbawlsavqOaQsIQupdC7+LKKRew+ZWbieIRs
f9f/Mxm3AgMBAAECggEAGCra5STAmZapllXV7fL3LexmxjAaxchivfTBPdL1rmOQ
aIL8nlV/yMMiomSCxmoOIizOVPh+ajU3t3X+8iQDGkXIA712gOxKCWS0A1PLxFRz
Xc6cd7DfhPH0L+Zxh5iFq9mPLckOEIZ85vTAHVlFXcTj7euN5Dya+32Fp1l8kkGF
8z1tCadCF6HGw86BT/TgddFvLP7g/hPFag0e12AqWPTnSD3bgtLGYWwV8PQZBPCk
2FIKnryx4YVPbWWqDnZBRqLWH7Al792LcrJXWY/sONFo4041AvefREFuBFmZ/rjN
4CpqQHb2XfCpPK8ejnG6p8J4KdrinWqU99uiiMkAaQKBgQDG4KiJyKoLpx2Ju+76
fpm5FSaDEj9Vj1FeDV5x0askh5FImW4X+KK0NAL68wKltD2/8qxUfuY1kl+xVY7b
eSBbL2iCqhmBtb4zIBWQ3pbTlALvsdpvTFuewDqinaYbvGrRT310f89NgefKbDvf
lpD070TSyLYauDjtLdVKSb0CPwKBgQC6ihESLU2BN3pSU79dqlhfc2ownG8c6hoR
yagmh21vijXLydONlvULNFuEsFlUukcZpkUzgXH/7IbOCH9rnV9TssejVL1wQsEC
hwKpQzY7N2kd3rW90AN3RGMmc2u9c9xtRIQnkmWHqCf+cFfylcsHG0zNy9s0UEJS
gAl3J42aiQKBgCG3nvtVKPc2yvw5/4c6hYdqfZAFPPWdibb/Xz6+xFw6G7iKQq8P
uU4B72tqXc2IJFvxoaPlq9PzUAP5tHGjNIghHn/gpNhn3qo+S0m3YyzV0DWhGp55
/KKKhqZhQfM724RHDMb+kD/cwVaBSRlcJpFQK4PtAWrARu53Mc0ZeVDzAoGAIglL
MBvgBnHO+fKZ+kc4tMHkYFZK1+XHN/OpoM4ZI77+Ld73oOAoehDlmgJralBK5N03
xzwZRu8rcbCPP12JpUX7s0uk/TTQ7tsfmy7OWGO15GNcmfO4jiyGQt/QitL3J2DX
FDlcGTKPiZeKFJNMZlGO5AYMSzFRyKfgEkO/TLECgYEAu0puaPmjJvMDMhbfe+A2
mOrVnPFbwwXpino3j8WsEOqP8ZqTy5mEBjcHhAW0ysN8AOj1lS+q0dyhBrk9hLX6
4Vr+bh7g+vlkb9nCI2p56XI8n63isaPinReYNVll6mCyJSQ6hHQQ6KmiwS+la8Kw
PJgIHCOoNMuo5BKOn5sQqjE=
-----END PRIVATE KEY-----',
            'client_email' => 'study-abroad@study-abroad-467717.iam.gserviceaccount.com',
            'client_id' => '114642855170967485155',
            'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
            'token_uri' => 'https://oauth2.googleapis.com/token',
            'auth_provider_x509_cert_url' => 'https://www.googleapis.com/oauth2/v1/certs',
            'client_x509_cert_url' => 'https://www.googleapis.com/robot/v1/metadata/x509/study-abroad%40study-abroad-467717.iam.gserviceaccount.com',
            'universe_domain' => 'googleapis.com',
            'calendar_id' => '8348016d3c3cb84a27cd23ce4e3200ca58c85ecf074ca28149acf1312e6223eb@group.calendar.google.com',
            'is_active' => true,
        ]);

        $this->command->info('Google Calendar credentials seeded successfully!');
    }
}
