from flask import Flask, request, jsonify
import cv2
import numpy as np

app = Flask(__name__)


def ekstrak_fitur(data_gambar):
    """Mengubah data gambar (bytes) menjadi 512 angka histogram warna HSV."""
    # 1. Ubah bytes menjadi gambar OpenCV
    array = np.frombuffer(data_gambar, dtype=np.uint8)
    gambar = cv2.imdecode(array, cv2.IMREAD_COLOR)
    if gambar is None:
        return None  # file bukan gambar / gambar rusak

    # 2. Samakan ukuran, 3. ubah ke HSV
    gambar = cv2.resize(gambar, (256, 256))
    hsv = cv2.cvtColor(gambar, cv2.COLOR_BGR2HSV)

    # 4. Hitung histogram 8 x 8 x 8 = 512 bin
    hist = cv2.calcHist([hsv], [0, 1, 2], None, [8, 8, 8], [0, 180, 0, 256, 0, 256])

    # 5. Ratakan dan normalisasi (total = 1)
    fitur = hist.flatten()
    fitur = fitur / fitur.sum()

    # 6. Bulatkan 6 angka di belakang koma
    return [round(float(nilai), 6) for nilai in fitur]


@app.route("/", methods=["GET"])
def beranda():
    return jsonify({"success": True, "message": "Server CBIR Python berjalan"})


@app.route("/extract", methods=["POST"])
def extract():
    # Pastikan ada file yang dikirim dengan nama "image"
    if "image" not in request.files:
        return jsonify({"success": False, "message": "File dengan nama 'image' tidak ditemukan"}), 400

    file = request.files["image"]
    fitur = ekstrak_fitur(file.read())

    if fitur is None:
        return jsonify({"success": False, "message": "File bukan gambar yang valid"}), 400

    return jsonify({"success": True, "dimensions": len(fitur), "features": fitur})


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=True)