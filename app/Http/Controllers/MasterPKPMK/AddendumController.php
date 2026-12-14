<?php

namespace App\Http\Controllers\MasterPKPMK;

use App\Http\Controllers\Controller;
use App\Models\MasterAgunan\JamDeposito;
use App\Models\MasterAgunan\JamKenda;
use App\Models\MasterAgunan\JamTanah;
use App\Models\MasterKredit\Debitur;
use App\Models\MasterKredit\Kredit;
use App\Models\MasterKredit\Penjamin;
use App\Models\MasterKredit\PikarEks;
use App\Models\MasterMUK\Muk;
use App\Models\MasterPKPMK\PkPmk;
use App\Models\MasterPKPMK\PkPmkAddendum;
use App\Models\Output\LogActivity;
use App\Models\Output\MonitoringAo;
use App\Services\PerjanjianKredit\PK\AddendumServices;
use App\Services\PerjanjianKredit\PK\PkServices;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

class AddendumController extends Controller
{
    protected $PkServices;
    protected $AddServices;
    public function __construct(PkServices $pkServices, AddendumServices $AddServices)
    {
        $this->PkServices = $pkServices;
        $this->AddServices = $AddServices;
    }


    public function create($idKredit)
    {
        $ids = base64_decode($idKredit);
        $kredit = Kredit::find($ids);
        $debitur = Debitur::find($kredit->id_debitur);
        $muk = Muk::where('id_kredit', $ids)->first();
        $pkpmk = PkPmk::where('id_cabang', Auth::user()->id_cabang)->orderBy('id_pkpmk', 'asc')->get();

        $jam_tanah = JamTanah::where('id_kredit', $kredit->id_kredit)->get();
        $jam_kenda = JamKenda::where('id_kredit', $kredit->id_kredit)->get();
        $jam_depo = JamDeposito::where('id_kredit', $kredit->id_kredit)->get();
        $pikarEks = PikarEks::where('id_kredit', $kredit->id_kredit)->first();

        $tigaBulan = now()->subMonths(3)->startOfMonth()->format('Y-m-d');
        $prospekAO = MonitoringAo::where('no_hp_cadeb', $kredit->debitur->no_telp)
            ->where('id_cabang', $kredit->id_cabang)
            ->where('nama_ao', $kredit->petugas_penerima)
            // ->where('status', 'Create SPK')
            ->whereBetween('tgl_kunjungan', [$tigaBulan, now()])
            ->orderByDesc('kunjungan_ke')
            ->get();

        return view('page.master-perjanjian-kredit.addendum.create', [
            'title' => 'Create Perjanjian Kredit',
            'kredit' => $kredit,
            'debitur' => $debitur,
            'id_muk' => $muk->id_muk,
            'jam_tanah' => $jam_tanah,
            'jam_kenda' => $jam_kenda,
            'jam_depo' => $jam_depo,
            'pikar' => $pikarEks,
            'pkpmk' => $pkpmk,
            'metode' => null,
            'prospekAO' => $prospekAO,
        ]);
    }


    public function edit($idKredit)
    {
        $ids = base64_decode($idKredit);
        $kredit = Kredit::find($ids);
        $debitur = Debitur::find($kredit->id_debitur);
        $muk = Muk::where('id_kredit', $ids)->first();
        $pkpmk = PkPmk::where('id_cabang', Auth::user()->id_cabang)->orderBy('id_pkpmk', 'asc')->get();

        $jam_tanah = JamTanah::where('id_kredit', $kredit->id_kredit)->get();
        $jam_kenda = JamKenda::where('id_kredit', $kredit->id_kredit)->get();
        $jam_depo = JamDeposito::where('id_kredit', $kredit->id_kredit)->get();
        $pikarEks = PikarEks::where('id_kredit', $kredit->id_kredit)->first();

        $tigaBulan = now()->subMonths(3)->startOfMonth()->format('Y-m-d');
        $prospekAO = MonitoringAo::where('no_hp_cadeb', $kredit->debitur->no_telp)
            ->where('id_cabang', $kredit->id_cabang)
            ->where('nama_ao', $kredit->petugas_penerima)
            // ->where('status', 'Create SPK')
            ->whereBetween('tgl_kunjungan', [$tigaBulan, now()])
            ->orderByDesc('kunjungan_ke')
            ->get();

        return view('page.master-perjanjian-kredit.addendum.create', [
            'title' => 'Edit Perjanjian Kredit',
            'kredit' => $kredit,
            'debitur' => $debitur,
            'id_muk' => $muk->id_muk,
            'jam_tanah' => $jam_tanah,
            'jam_kenda' => $jam_kenda,
            'jam_depo' => $jam_depo,
            'pikar' => $pikarEks,
            'pkpmk' => $pkpmk,
            'metode' => 'Edit',
            'prospekAO' => $prospekAO,
        ]);
    }


    public function store(Request $request)
    {
        // dd($request->all());
        $pkpmk = $this->AddServices->AddendumStore($request->all());

        if (!empty($request->id_addendum)) {
            $tanda = '(u)';
            $notif = 'DiUpdate';
        } else {
            $tanda = '(+)';
            $notif = 'Ditambahkan';
        }

        // Log Aktivitas
        if (Auth::user()->jabatan != 'TSI') {
            LogActivity::AddLog("{$tanda} Data Addendum | SPK: {$pkpmk->kredit->no_spk} | NIK: {$pkpmk->debitur->nik} | Nama: {$pkpmk->debitur->nama_debitur}");
        }

        return redirect('addendum')->with('AlertSuccess', 'Data Addendum Berhasil ' . $notif);
    }


    public function show($idPkpmk)
    {
        $ids = Crypt::decrypt($idPkpmk);

        $pkpmk = PkPmkAddendum::find($ids);

        return view('page.master-perjanjian-kredit.addendum.show', [
            'title' => 'Show Data',
            'pkpmk' => $pkpmk
        ]);
    }


    public function showDetail($idPkpmk)
    {
        $ids = Crypt::decrypt($idPkpmk);
        $pkpmk = PkPmkAddendum::find($ids);
        $jam_tanah = JamTanah::where('id_kredit', $pkpmk->id_kredit)->get();
        $jam_kenda = JamKenda::where('id_kredit', $pkpmk->id_kredit)->get();
        $jam_depo = JamDeposito::where('id_kredit', $pkpmk->id_kredit)->get();
        $pikarEks = PikarEks::where('id_kredit', $pkpmk->id_kredit)->first();
        $penjamin = Penjamin::where('id_kredit', $pkpmk->id_kredit)->get();
        $addDobel = PkPmkAddendum::where('id_pkpmk', $pkpmk->id_pkpmk)->orderBy('created_at', 'ASC')->get();
        $dcx = persen_id($pkpmk->persetujuan->besar_bunga);
        // dd($pkpmk->cabang->tgl_lahir);


        return view('page.master-perjanjian-kredit.addendum.show-detail', [
            'title' => 'Show Data',
            'pkpmk' => $pkpmk,
            'jam_tanah' => $jam_tanah,
            'jam_kenda' => $jam_kenda,
            'jam_depo' => $jam_depo,
            'pikar' => $pikarEks,
            'penjamin' => $penjamin,
            'addDobel' => $addDobel,
        ]);
    }


    // print SPPK
    public function printSppk($idPkpmk)
    {
        $this->authorize('createLegal', PkPmkAddendum::class);
        $ids = Crypt::decrypt($idPkpmk);
        $pkpmkV = PkPmkAddendum::find($ids);

        $jam_tanah = JamTanah::where('id_kredit', $pkpmkV->id_kredit)->get();
        $jam_kenda = JamKenda::where('id_kredit', $pkpmkV->id_kredit)->get();
        $jam_depo = JamDeposito::where('id_kredit', $pkpmkV->id_kredit)->get();
        $penjamin = Penjamin::where('id_kredit', $pkpmkV->id_kredit)->get();

        // create no sppk dan logika lainnya
        $pkpmk = $this->AddServices->genetareSppk($ids, 'Addendum');

        $pdf = Pdf::loadView(
            'page.master-perjanjian-kredit.pk.print-sppk',
            [
                'title' => 'Print Data SPPK An-' . $pkpmk->debitur->nama_debitur,
                'pkpmk' => $pkpmk,
                'jam_tanah' => $jam_tanah,
                'jam_kenda' => $jam_kenda,
                'jam_depo' => $jam_depo,
                'penjamin' => $penjamin,
            ]
        );
        $pdf->setPaper('A4', 'potrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
            ]);

        return $pdf->stream('Print SPPK An.' . $pkpmk->debitur->nama_debitur . '.pdf');
    }


    // print PK
    public function printPk($idPkpmk)
    {
        $this->authorize('createLegal', PKPmk::class);
        $ids = Crypt::decrypt($idPkpmk);
        $pkpmkV = PkPmkAddendum::find($ids);
        $jam_tanah = JamTanah::where('id_kredit', $pkpmkV->id_kredit)->get();
        $jam_kenda = JamKenda::where('id_kredit', $pkpmkV->id_kredit)->get();
        $jam_depo = JamDeposito::where('id_kredit', $pkpmkV->id_kredit)->get();
        // $pikarEks = PikarEks::where('id_kredit', $pkpmkV->id_kredit)->first();
        $penjamin = Penjamin::where('id_kredit', $pkpmkV->id_kredit)->get();
        $addDobel = PkPmkAddendum::where('id_pkpmk', $pkpmkV->id_pkpmk)->orderBy('created_at', 'ASC')->get();

        $judul =  $pkpmkV->persetujuan->jns_kredit == 'Angsuran' ? 'PK' : 'PMK';

        // simpan Versi PK saat ini
        $pkpmkV->update([
            'pk_version' => 'F.KSB/KRD.PK.Add/Vr.5.1/2026'
        ]);

        // create no sppk dan logika lainnya
        $pkpmk = $this->AddServices->genetarePk($ids);

        // monitoring AO 
        $monitoring = MonitoringAo::where('no_hp_cadeb', $pkpmkV->debitur->no_telp)->orderByDesc('id')->first();
        if ($monitoring) {
            $monitoring->update([
                'status_pk' => 'Cetak PK',
            ]);
        }

        $pdf = Pdf::loadView(
            'page.master-perjanjian-kredit.addendum.print-addendum',
            [
                'title' => 'Print Data PK An-' . $pkpmk->debitur->nama_debitur,
                'pkpmk' => $pkpmk,
                'jam_tanah' => $jam_tanah,
                'jam_kenda' => $jam_kenda,
                'jam_depo' => $jam_depo,
                'pk_version' => $pkpmk->pk_version,
                'penjamin' => $penjamin,
                'addDobel' => $addDobel,
            ]
        );
        $pdf->setPaper('A4', 'potrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
            ]);

        $safeName = preg_replace('/[\/\\\\]/', '_', $pkpmk->no_addendum);

        return $pdf->stream($judul . ' An.' . $pkpmk->debitur->nama_debitur . ' No. ' . $safeName . ' - ' . $pkpmk->kredit->kategori_spk . ' (' . $pkpmk->kredit->detail_kategori_spk . ')' . '.pdf');
    }

    // print SPA
    public function printSpa($idPkpmk)
    {
        $this->authorize('createLegal', PkPmkAddendum::class);

        $print = $this->PkServices->genetareSpa($idPkpmk, 'Addendum');

        return $print;
    }


    // print SPPJF
    public function printSppjf($idPkpmk)
    {
        $this->authorize('createLegal', PkPmkAddendum::class);

        $print = $this->PkServices->genetareSppjf($idPkpmk, 'Addendum');

        return $print;
    }

    // print Tpbj
    public function printTpbj($idPkpmk)
    {
        $this->authorize('createLegal', PkPmkAddendum::class);

        $print = $this->PkServices->genetareTpbj($idPkpmk, 'Addendum');

        return $print;
    }

    // print Sptma
    public function printSptma($idPkpmk)
    {
        $this->authorize('createLegal', PkPmkAddendum::class);

        $print = $this->PkServices->genetareSptma($idPkpmk, 'Addendum');

        return $print;
    }
}
