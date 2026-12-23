(function () {
    "use strict";

    /* ---------- Form absensi (halaman utama) ---------- */
    var form = document.getElementById("absen-form");
    if (form) {
        var tabs = document.querySelectorAll(".tab[data-kategori]");
        var inputKategori = document.getElementById("kategori");
        var labelKategori = document.getElementById("kategori-label");
        var notif = document.getElementById("notif");
        var btn = document.getElementById("btn-absen");
        var inputNama = document.getElementById("nama");
        var inputKelas = document.getElementById("kelas");

        function setKategori(k) {
            inputKategori.value = k;
            labelKategori.textContent = k;
            tabs.forEach(function (t) {
                var on = t.getAttribute("data-kategori") === k;
                t.classList.toggle("active", on);
                t.setAttribute("aria-selected", on ? "true" : "false");
            });
            if (window.history && history.replaceState) {
                history.replaceState(
                    null,
                    "",
                    "?kategori=" + encodeURIComponent(k),
                );
            }
        }
        tabs.forEach(function (t) {
            t.addEventListener("click", function () {
                setKategori(t.getAttribute("data-kategori"));
            });
        });

        function show(type, msg) {
            notif.className = "notif " + type + " pop";
            notif.textContent = msg;
            notif.scrollIntoView({ behavior: "smooth", block: "nearest" });
        }
        function rapikan(s) {
            return s.replace(/\s+/g, " ").trim();
        }

        form.addEventListener("submit", function (e) {
            e.preventDefault();
            var nama = rapikan(inputNama.value);
            var kelas = rapikan(inputKelas.value);
            inputNama.value = nama;
            inputKelas.value = kelas;

            if (!nama && !kelas) {
                show("error", "Nama dan kelas wajib diisi.");
                inputNama.focus();
                return;
            }
            if (!nama) {
                show("error", "Nama wajib diisi.");
                inputNama.focus();
                return;
            }
            if (!kelas) {
                show("error", "Kelas wajib diisi.");
                inputKelas.focus();
                return;
            }
            if (nama.length > 100) {
                show("error", "Nama maksimal 100 karakter.");
                inputNama.focus();
                return;
            }
            if (kelas.length > 30) {
                show("error", "Kelas maksimal 30 karakter.");
                inputKelas.focus();
                return;
            }

            btn.disabled = true;
            var oldText = btn.textContent;
            btn.textContent = "Menyimpan...";

            fetch(form.action, {
                method: "POST",
                headers: {
                    "X-Requested-With": "fetch",
                    Accept: "application/json",
                },
                body: new FormData(form),
                credentials: "same-origin",
            })
                .then(function (r) {
                    return r.json();
                })
                .then(function (d) {
                    show(d.ok ? "success" : "error", d.message);
                    if (d.ok) {
                        inputNama.value = "";
                        inputKelas.value = "";
                    }
                })
                .catch(function () {
                    show(
                        "error",
                        "Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.",
                    );
                })
                .then(function () {
                    btn.disabled = false;
                    btn.textContent = oldText;
                });
        });

        /* Jam tampilan (hanya tampilan; waktu absensi tetap dicatat server) */
        var clock = document.getElementById("clock");
        if (clock) {
            var offset =
                parseInt(clock.getAttribute("data-server-ms"), 10) - Date.now();
            var elDate = document.getElementById("clock-date");
            var elTime = document.getElementById("clock-time");
            var HARI = [
                "Minggu",
                "Senin",
                "Selasa",
                "Rabu",
                "Kamis",
                "Jumat",
                "Sabtu",
            ];
            var BULAN = [
                "Januari",
                "Februari",
                "Maret",
                "April",
                "Mei",
                "Juni",
                "Juli",
                "Agustus",
                "September",
                "Oktober",
                "November",
                "Desember",
            ];
            var p = function (n) {
                return (n < 10 ? "0" : "") + n;
            };
            var tick = function () {
                var d = new Date(Date.now() + offset);
                // Konversi ke WIB (UTC+7) terlepas dari zona waktu perangkat
                var w = new Date(
                    d.getTime() + d.getTimezoneOffset() * 60000 + 7 * 3600000,
                );
                elDate.textContent =
                    HARI[w.getDay()] +
                    " " +
                    w.getDate() +
                    " " +
                    BULAN[w.getMonth()] +
                    " " +
                    w.getFullYear();
                elTime.textContent =
                    p(w.getHours()) +
                    ":" +
                    p(w.getMinutes()) +
                    ":" +
                    p(w.getSeconds());
            };
            tick();
            setInterval(tick, 1000);
        }
    }

})();

// Sorting System

const sortToggle = document.getElementById("sort-toggle");
const sortPanel = document.getElementById("sort-panel");
const sortSelect = document.getElementById("s-sort");
const sortForm = document.getElementById("sort-form");

if (sortToggle && sortPanel) {
    sortToggle.addEventListener("click", () => {
        const isOpen = !sortPanel.hidden;

        sortPanel.hidden = isOpen;
        sortToggle.setAttribute("aria-expanded", String(!isOpen));
    });

    document.addEventListener("click", function (event) {
        const klikToggle = sortToggle.contains(event.target);
        const klikPanel = sortPanel.contains(event.target);

        if (!klikToggle && !klikPanel) {
            sortPanel.hidden = true;
            sortToggle.setAttribute("aria-expanded", "false");
        }
    });
}

if (sortSelect && sortForm) {
    sortSelect.addEventListener("change", () => {
        sortForm.requestSubmit();
    });
}

const inputNama = document.getElementById('nama');
const selectKelas = document.getElementById('kelas');
selectKelas.addEventListener('pointerdown', function () {
    if (document.activeElement === inputNama) {
        inputNama.blur();
    }
});