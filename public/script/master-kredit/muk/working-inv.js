// Working investment
const kmk = document.getElementById("kmk");
const inventory = document.getElementById("inventory");
const piutang_usaha = document.getElementById("piutang_usaha");
const utang_usaha = document.getElementById("utang_usaha");
const kmk_inputs = document.querySelectorAll(
    "#inventory, #piutang_usaha, #utang_usaha",
);
const hpp = document.getElementById("omset_harga_pokok");
const pendapatan = document.getElementById("omset_usaha");
const jnsKredit = document.getElementById("jns_kredit");
const persen_gpm = document.getElementById("persen_gpm");

const totalBDKMK = document.getElementById("total_bd_modal_kerja");
const totalBDKMKv = document.getElementById("total_bd_modal_kerja_view");

$("#jns_bjk").on("change", function () {
    updateKmk();
});

function updateKmk() {
    let inv = toNumber(inventory.dataset.rawValue || inventory.value);
    let piutang = toNumber(
        piutang_usaha.dataset.rawValue || piutang_usaha.value,
    );
    let utang = toNumber(utang_usaha.dataset.rawValue || utang_usaha.value);

    let total = inv + piutang - utang;

    let BDKMK = toNumber(totalBDKMKv.value);
    let totalWI = 0;

    if (total > BDKMK) {
        totalWI = total - BDKMK;
    } else {
        totalWI = 0;
    }

    totalFix = Math.round(totalWI);
    kmk.value = setFormatRupiah(totalFix);
    kmk.classList.remove("is-invalid");
    kmk.classList.add("is-valid");

    // matikan button save jika total WI 0 dan tujuannya modal kerja
    const kreditTujuan = document.getElementById("kredit_tujuan_pengajuan");
    const buttonSave = document.getElementById("simpan");
    const peringatan = document.getElementById("peringatan");
    const jumlah_disetujui = document.getElementById("jumlah_disetujui");
    const jns_bjk = document.getElementById("jns_bjk");
    const kategori_spk = document.getElementById("kategori_spk");

    if (
        kreditTujuan.value == "Modal Kerja" &&
        toNumber(jumlah_disetujui.value) > totalWI &&
        jns_bjk.value == "Non-Pertanian" &&
        kategori_spk.value != "Restruck"
    ) {
        buttonSave.setAttribute("disabled", "true");
        peringatan.classList.remove("d-none");
    } else {
        buttonSave.removeAttribute("disabled");
        peringatan.classList.add("d-none");
    }
}
setInputs(kmk_inputs, updateKmk);

const doh_1 = document.getElementById("doh_1");
function updateDoh1() {
    let inv = toNumber(inventory.dataset.rawValue || inventory.value);
    let total = 0;

    if (jnsKredit.value == "Berjangka") {
        let omset = toNumber(bjk_omset.dataset.rawValue || bjk_omset.value);
        total = (inv / omset) * 30;
        total = Math.round(total);
    } else {
        let harga_pp = toNumber(hpp.dataset.rawValue || hpp.value);
        total = (inv / harga_pp) * 30;
        total = Math.round(total);
    }

    doh_1.value = setFormatRupiah(total);
    doh_1.classList.remove("is-invalid");
    doh_1.classList.add("is-valid");
}
if (jnsKredit.value == "Berjangka") {
    [bjk_omset, inventory].forEach((input) => {
        input.addEventListener("input", updateDoh1);
    });
} else {
    [hpp, pendapatan, inventory, persen_gpm].forEach((input) => {
        input.addEventListener("input", updateDoh1);
    });
}

const doh_2 = document.getElementById("doh_2");
function updateDoh2() {
    let piutang = toNumber(
        piutang_usaha.dataset.rawValue || piutang_usaha.value,
    );
    let total = 0;

    if (jnsKredit.value == "Berjangka") {
        let periode =
            bjk_periode_usaha.dataset.rawValue || bjk_periode_usaha.value;
        let omset = toNumber(bjk_omset.dataset.rawValue || bjk_omset.value);
        total = (piutang / omset) * 30;
        total = Math.round(total);
    } else {
        let omset = toNumber(pendapatan.dataset.rawValue || pendapatan.value);
        total = (piutang / omset) * 30;
        total = Math.round(total);
    }

    doh_2.value = setFormatRupiah(total);
    doh_2.classList.remove("is-invalid");
    doh_2.classList.add("is-valid");
}
if (jnsKredit.value == "Berjangka") {
    [bjk_periode_usaha, piutang_usaha].forEach((input) => {
        input.addEventListener("input", updateDoh2);
    });
} else {
    [pendapatan, piutang_usaha].forEach((input) => {
        input.addEventListener("input", updateDoh2);
    });
}

const doh_3 = document.getElementById("doh_3");
function updateDoh3() {
    let utang = toNumber(utang_usaha.dataset.rawValue || utang_usaha.value);
    let total = 0;

    if (jnsKredit.value == "Berjangka") {
        let omset = toNumber(bjk_omset.dataset.rawValue || bjk_omset.value);
        total = (utang / omset) * 30;
        total = Math.round(total);
    } else {
        let omset = toNumber(pendapatan.dataset.rawValue || pendapatan.value);
        total = (utang / omset) * 30;
        total = Math.round(total);
    }

    doh_3.value = setFormatRupiah(total);
    doh_3.classList.remove("is-invalid");
    doh_3.classList.add("is-valid");
}

if (jnsKredit.value == "Berjangka") {
    [bjk_omset, utang_usaha].forEach((input) => {
        input.addEventListener("input", updateDoh3);
    });
} else {
    [pendapatan, utang_usaha].forEach((input) => {
        input.addEventListener("input", updateDoh3);
    });
}
