document.addEventListener("DOMContentLoaded", function () {
    // 1. Validasi Client-Side Form Login
    const formLogin = document.getElementById("formLogin");
    if (formLogin) {
        formLogin.addEventListener("submit", function (e) {
            const email = document.getElementById("email").value.trim();
            const password = document.getElementById("password").value;
            if (!email || !password) {
                e.preventDefault();
                alert("Email dan kata sandi wajib diisi!");
            }
        });
    }

    // 2. Validasi Client-Side Form Register
    const formRegister = document.getElementById("formRegister");
    if (formRegister) {
        formRegister.addEventListener("submit", function (e) {
            const nama = document.getElementById("nama_lengkap").value.trim();
            const nim = document.getElementById("nim_nip").value.trim();
            const email = document.getElementById("email").value.trim();
            const pass = document.getElementById("password").value;
            const konf = document.getElementById("konfirmasi_password").value;

            if (!nama || !nim || !email || !pass) {
                e.preventDefault();
                alert("Semua kolom pendaftaran wajib diisi!");
                return;
            }
            if (pass.length < 6) {
                e.preventDefault();
                alert("Kata sandi minimal harus 6 karakter!");
                return;
            }
            if (pass !== konf) {
                e.preventDefault();
                alert("Konfirmasi kata sandi tidak cocok!");
            }
        });
    }

    // 3. Validasi Kata Kasar & Penghitung Karakter Form Keluh Kesah
    const formKeluhan = document.getElementById("formKeluhan");
    const isiKeluhan = document.getElementById("isi_keluhan");
    const charCount = document.getElementById("charCount");

    if (isiKeluhan && charCount) {
        const updateCount = () => {
            charCount.textContent = isiKeluhan.value.length + " / 1000 karakter";
        };
        isiKeluhan.addEventListener("input", updateCount);
        updateCount();
    }

    if (formKeluhan) {
        const kataTerlarang = ["anjing", "bangsat", "bajingan", "tolol", "goblok", "babi", "asu"];
        formKeluhan.addEventListener("submit", function (e) {
            const judul = document.getElementById("judul").value.toLowerCase();
            const isi = isiKeluhan.value.toLowerCase();
            const gabungan = judul + " " + isi;

            const ditemukan = kataTerlarang.find(kata => gabungan.includes(kata));
            if (ditemukan) {
                e.preventDefault();
                alert("Mohon gunakan bahasa yang sopan. Terdeteksi kata yang tidak pantas.");
            }
        });
    }

    // 4. Filter Kategori & Pencarian pada Papan Aspirasi Publik
    const filterKategori = document.getElementById("filterKategori");
    const searchKeluhan = document.getElementById("searchKeluhan");
    const feedItems = document.querySelectorAll(".feed-card");

    function terapkanFilter() {
        if (!feedItems.length) return;
        const katDipilih = filterKategori ? filterKategori.value : "all";
        const kataKunci = searchKeluhan ? searchKeluhan.value.toLowerCase().trim() : "";

        feedItems.forEach(item => {
            const katItem = item.getAttribute("data-kategori");
            const teksItem = item.textContent.toLowerCase();
            const cocokKat = (katDipilih === "all" || katItem === katDipilih);
            const cocokTeks = teksItem.includes(kataKunci);

            item.style.display = (cocokKat && cocokTeks) ? "block" : "none";
        });
    }

    if (filterKategori) filterKategori.addEventListener("change", terapkanFilter);
    if (searchKeluhan) searchKeluhan.addEventListener("input", terapkanFilter);
});