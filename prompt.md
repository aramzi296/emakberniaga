ganti aplikasi database ke craig_db. tidak perlu pindahkan data yang ada di database dapur_bukit_tempayan ke craig_db. kita mulai dari nol lagi di craig_db. 

pada halaman registrasi, tambahkan input email sebelum input kata sandi.

maka ini aturan field penyimpanan data dari formulir registrasi yang disubmit:

1. nomor whatsapp. 

nomor disanitasi menjadi format whatsapp 628xxx. setelah nomor betul, periksa di usermetas apakah nomor wa ini sudah ada. jika wa sudah ada di dabase, maka 

jika belum ada, maka buat sebuah email dengan format [nomor_wa] + [.] + [tiga angka acak] + [@sebatam.com]. contohnya: 628117007201.589@sebatam.com. 

jika nomor wa sudah ada di usermeta maka 

2. nama
