# bandingkan.py
# Latihan Pertemuan 11: membandingkan DUA gambar dengan Cosine Similarity

import sys
import cv2
import numpy as np


def ekstrak_fitur(nama_file):
    gambar = cv2.imread(nama_file)
    if gambar is None:
        print("Gagal membaca", nama_file)
        exit()
    gambar = cv2.resize(gambar, (256, 256))
    hsv = cv2.cvtColor(gambar, cv2.COLOR_BGR2HSV)
    hist = cv2.calcHist([hsv], [0, 1, 2], None, [8, 8, 8], [0, 180, 0, 256, 0, 256])
    fitur = hist.flatten()
    return fitur / fitur.sum()


def cosine_similarity(a, b):
    # (A . B) / (|A| x |B|)
    return float(np.dot(a, b) / (np.linalg.norm(a) * np.linalg.norm(b)))


file1 = sys.argv[1] if len(sys.argv) > 1 else "senja_1.jpeg"
file2 = sys.argv[2] if len(sys.argv) > 2 else "senja_2.jpeg"

fitur1 = ekstrak_fitur(file1)
fitur2 = ekstrak_fitur(file2)

skor = cosine_similarity(fitur1, fitur2)
print(f"Skor {file1} vs {file2}: {skor:.4f} ({skor * 100:.2f}%)")

skor_sama = cosine_similarity(fitur1, fitur1)
print(f"Skor {file1} vs dirinya sendiri: {skor_sama:.4f}")