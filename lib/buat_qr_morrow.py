
import qrcode
from pathlib import Path

folder = Path("assets/qr_codes_lokal")
folder.mkdir(parents=True, exist_ok=True)

for nomor in range(1, 7):
    meja = f"{nomor:02d}"
    url = f"http://10.90.28.140:8080/?table={meja}"

    qr = qrcode.QRCode(
        version=None,
        error_correction=qrcode.constants.ERROR_CORRECT_H,
        box_size=12,
        border=4,
    )

    qr.add_data(url)
    qr.make(fit=True)

    gambar = qr.make_image(
        fill_color="black",
        back_color="white",
    )

    nama_file = folder / f"morrow_table_{meja}.png"
    gambar.save(nama_file)

    print(f"Berhasil dibuat: {nama_file} -> {url}")

print("\nSelesai membuat 6 QR Code.")
