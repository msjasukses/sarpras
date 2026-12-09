// Mesin 3D bersama untuk halaman isi ruangan dan isi gedung.
// Arah: papan tulis di dinding -x, pintu/koridor di dinding +z. Barang dengan putaran 0 menghadap +z. Satuan meter.
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { HDRLoader } from 'three/addons/loaders/HDRLoader.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { GTAOPass } from 'three/addons/postprocessing/GTAOPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

export { THREE };
export const TINGGI = 3.3; // tinggi ruangan
const PI = Math.PI;

/* ---------- Bahan ---------- */

const warna = (color, roughness = .7, lain = {}) => new THREE.MeshStandardMaterial({ color, roughness, ...lain });

function kanvas(ukuran, gambar) {
    const c = document.createElement('canvas');
    c.width = c.height = ukuran;
    gambar(c.getContext('2d'), ukuran);
    const t = new THREE.CanvasTexture(c);
    t.colorSpace = THREE.SRGBColorSpace;
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.anisotropy = 8;
    return t;
}

// Satu gambar = 4 × 4 keramik 40 cm
const keramik = kanvas(1024, (g, n) => {
    g.fillStyle = '#a9a59c';
    g.fillRect(0, 0, n, n);
    const s = n / 4;
    for (let i = 0; i < 16; i++) {
        const x = (i % 4) * s, y = Math.floor(i / 4) * s, terang = 88 + (i * 7 % 5) * .7;
        g.fillStyle = `hsl(42 16% ${terang}%)`;
        g.fillRect(x + 2, y + 2, s - 4, s - 4);
        for (let k = 0; k < 260; k++) {
            g.fillStyle = `hsl(38 18% ${68 + Math.random() * 25}% / .35)`;
            g.fillRect(x + 3 + Math.random() * (s - 8), y + 3 + Math.random() * (s - 8), 1 + Math.random() * 2, 1 + Math.random() * 2);
        }
    }
});
const seratKayu = kanvas(512, (g, n) => {
    g.fillStyle = '#9a6a3f';
    g.fillRect(0, 0, n, n);
    for (let i = 0; i < 240; i++) {
        g.strokeStyle = `hsl(${24 + Math.random() * 8} 45% ${24 + Math.random() * 26}% / .25)`;
        g.lineWidth = .5 + Math.random() * 2.5;
        const x = Math.random() * n;
        g.beginPath();
        g.moveTo(x, 0);
        g.bezierCurveTo(x + 14, n * .3, x - 14, n * .6, x, n);
        g.stroke();
    }
});

const B = {
    lantai: warna('#ffffff', .28, { map: keramik }),
    dinding: warna('#f3eee0', .9),
    dindingBawah: warna('#9cc3ae', .75),
    plint: warna('#6b5a4a', .6),
    kusen: warna('#e9ecef', .4),
    kaca: warna('#b9dcea', .05, { metalness: .1, transparent: true, opacity: .38 }),
    pintu: warna('#ffffff', .55, { map: seratKayu }),
    kayu: warna('#ffffff', .5, { map: seratKayu }),
    logam: warna('#b8bdc4', .3, { metalness: .85 }),
    putih: warna('#f5f6f7', .35),
    hitam: warna('#1b1d21', .4),
    abu: warna('#8f959d', .5),
    layar: warna('#0c1626', .15, { emissive: '#2c6fb8', emissiveIntensity: .55 }),
    papan: warna('#fbfcfd', .12),
    beton: warna('#cfccc4', .85),
};

/* ---------- Pembentuk geometri ---------- */

/** Kotak dengan titik acuan di tengah alas. */
function kotak(bahan, p, t, l, x = 0, y = 0, z = 0, tumpul = 0) {
    const m = new THREE.Mesh(tumpul ? new RoundedBoxGeometry(p, t, l, 3, tumpul) : new THREE.BoxGeometry(p, t, l), bahan);
    m.position.set(x, y + t / 2, z);
    return m;
}

function tabung(bahan, r, t, x = 0, y = 0, z = 0, rBawah = r) {
    const m = new THREE.Mesh(new THREE.CylinderGeometry(r, rBawah, t, 24), bahan);
    m.position.set(x, y + t / 2, z);
    return m;
}

const grup = (...isi) => new THREE.Group().add(...isi);

/** Gabungkan semua mesh menjadi satu geometri per bahan agar ringan digambar. */
function padukan(akar) {
    const per = new Map();
    akar.updateMatrixWorld(true);
    akar.traverse(o => {
        if (!o.isMesh) return;
        const g = (o.geometry.index ? o.geometry.toNonIndexed() : o.geometry.clone()).applyMatrix4(o.matrixWorld);
        Object.keys(g.attributes).forEach(a => ['position', 'normal', 'uv'].includes(a) || g.deleteAttribute(a));
        per.set(o.material, [...(per.get(o.material) ?? []), g]);
    });
    return [...per].map(([material, g]) => ({ material, geometry: mergeGeometries(g) }));
}

export function jadikanMesh(akar, bayangan = true) {
    return grup(...padukan(akar).map(({ geometry, material }) => {
        const m = new THREE.Mesh(geometry, material);
        m.castShadow = bayangan && !material.transparent;
        m.receiveShadow = true;
        return m;
    }));
}

/* ---------- Katalog barang ----------
   ph: model Poly Haven (CC0), buat: model buatan sendiri. ukuran [lebar, tinggi, dalam].
   alas: tinggi permukaan untuk menaruh barang, atas: barang yang ditaruh di meja,
   dinding: tinggi pemasangan di dinding, plafon: digantung. cari: pencocok nama inventaris. */

export const KATALOG = {
    meja_guru: { nama: 'Meja kerja / guru', ph: 'metal_office_desk', putar: PI, ukuran: [1.9, .75, .9], alas: .75, cari: /meja.*(guru|kerja|kantor|komputer|pegawai)/i },
    meja_siswa: { nama: 'Meja siswa', ph: 'SchoolDesk_01', ukuran: [.61, .76, .47], alas: .74, cari: /meja/i },
    kursi_plastik: { nama: 'Kursi plastik', ph: 'plastic_monobloc_chair_01', ukuran: [.64, .88, .63], cari: /(kursi|bangku).*plastik/i },
    kursi_siswa: { nama: 'Kursi siswa', ph: 'SchoolChair_01', ukuran: [.49, .87, .58], cari: /kursi|bangku/i },
    sofa: { nama: 'Sofa', ph: 'Sofa_01', ukuran: [1.57, .8, .66], cari: /sofa/i },
    lemari: { nama: 'Lemari', ph: 'drawer_cabinet', ukuran: [1.14, 1.88, .49], cari: /lemari|filing|locker|loker/i },
    rak_buku: {
        nama: 'Rak buku', ukuran: [1.2, 1.9, .34], cari: /rak/i, buat() {
            const g = grup(kotak(B.kayu, .03, 1.9, .34, -.585), kotak(B.kayu, .03, 1.9, .34, .585), kotak(B.kayu, 1.14, 1.9, .015, 0, 0, -.16));
            const sampul = ['#7f1d1d', '#1e3a8a', '#14532d', '#a16207', '#334155', '#9a3412', '#e7e5e4'].map(w => warna(w, .75));
            let acak = 7;
            const r = () => (acak = acak * 16807 % 2147483647) / 2147483647;
            for (let s = 0; s < 6; s++) {
                const y = .06 + s * .365;
                g.add(kotak(B.kayu, 1.14, .025, .33, 0, y));
                for (let x = -.55; s < 5 && x < .5;) {
                    const t = .02 + r() * .035, tinggi = .2 + r() * .1;
                    if (r() > .06) g.add(kotak(sampul[Math.floor(r() * 7)], t - .002, tinggi, .2 + r() * .04, x + t / 2, y + .025, -.02));
                    x += t;
                }
            }
            return g;
        },
    },
    rak_besi: { nama: 'Rak besi', ph: 'steel_frame_shelves_01', ukuran: [.97, 1.9, .45] },
    papan_tulis: {
        nama: 'Papan tulis', ukuran: [2.4, 1.2, .04], dinding: .95, cari: /papan|whiteboard/i, buat: () => grup(
            kotak(B.papan, 2.36, 1.16, .02, 0, .02, 0), kotak(B.logam, 2.4, .03, .04), kotak(B.logam, 2.4, .03, .04, 0, 1.17),
            kotak(B.logam, .03, 1.2, .04, -1.185), kotak(B.logam, .03, 1.2, .04, 1.185), kotak(B.logam, 1.2, .015, .09, 0, 0, .05),
            kotak(B.hitam, .12, .025, .04, -.3, .015, .06), kotak(warna('#b91c1c'), .11, .015, .015, .1, .015, .06), kotak(warna('#1d4ed8'), .11, .015, .015, .25, .015, .06)),
    },
    laptop: {
        nama: 'Laptop', ukuran: [.34, .24, .28], atas: true, cari: /laptop|notebook|chromebook/i, buat() {
            const tutup = grup(kotak(B.abu, .34, .22, .008, 0, 0, 0, .003), kotak(B.layar, .32, .195, .002, 0, .014, .005));
            tutup.position.set(0, .015, -.11);
            tutup.rotation.x = -.28;
            return grup(kotak(B.abu, .34, .016, .23, 0, 0, 0, .006), kotak(B.hitam, .3, .002, .1, 0, .016, -.03), kotak(B.hitam, .1, .002, .06, 0, .0155, .07), tutup);
        },
    },
    komputer: {
        nama: 'Komputer', ukuran: [.52, .42, .4], atas: true, cari: /komputer|\bpc\b|monitor|all.?in.?one/i, buat: () => grup(
            kotak(B.hitam, .2, .012, .16, 0, 0, -.08, .005), kotak(B.hitam, .035, .12, .02, 0, .01, -.1),
            kotak(B.hitam, .5, .3, .025, 0, .1, -.08, .008), kotak(B.layar, .48, .27, .003, 0, .118, -.067),
            kotak(B.hitam, .38, .014, .12, -.03, 0, .1, .005), kotak(B.hitam, .05, .02, .08, .22, 0, .1, .009)),
    },
    printer: {
        nama: 'Printer', ukuran: [.42, .22, .34], atas: true, cari: /printer|scanner|fotocopy|fotokopi/i, buat: () => grup(
            kotak(B.putih, .42, .17, .32, 0, 0, 0, .02), kotak(B.hitam, .36, .02, .02, 0, .06, .16), kotak(B.hitam, .38, .012, .26, 0, .17, 0, .005),
            kotak(B.papan, .22, .004, .12, 0, .055, .19), kotak(B.layar, .07, .003, .04, .13, .182, .1)),
    },
    mikroskop: { nama: 'Mikroskop', ph: 'industrial_microscope', ukuran: [.19, .41, .45], atas: true, cari: /mikroskop/i },
    torso: {
        nama: 'Alat peraga torso', ukuran: [.36, .78, .24], atas: true, cari: /torso|manekin|kerangka/i, buat() {
            const kulit = warna('#d9a57e', .55), badan = new THREE.Mesh(new THREE.LatheGeometry([[0, 0], [.13, 0], [.145, .06], [.12, .2], [.155, .36], [.17, .44], [.12, .51], [.05, .53], [.045, .58], [0, .58]].map(p => new THREE.Vector2(...p)), 32), kulit);
            badan.position.y = .04;
            badan.scale.z = .65;
            const kepala = new THREE.Mesh(new THREE.SphereGeometry(.085, 24, 18), kulit);
            kepala.position.y = .7;
            kepala.scale.set(.85, 1.12, .95);
            const organ = (w, x, y, r, s = 1) => { const m = new THREE.Mesh(new THREE.SphereGeometry(r, 16, 12), warna(w, .4)); m.position.set(x, y, .085); m.scale.set(1, s, .45); return m; };
            return grup(kotak(B.hitam, .3, .04, .22), badan, kepala, organ('#c96a6a', -.06, .42, .05, 1.5), organ('#c96a6a', .06, .42, .05, 1.5), organ('#8f1d1d', .012, .39, .033), organ('#7a3b22', -.035, .3, .055, .6), organ('#dba25f', 0, .19, .075, .9));
        },
    },
    cctv: {
        // Kamera kubah tempel plafon: dudukan bundar putih, kubah kaca gelap, lensa di dalamnya
        nama: 'CCTV', ukuran: [.15, .11, .15], plafon: true, cari: /cctv|kamera.*(pengawas|keamanan)|\bip.?cam|\bdvr\b|\bnvr\b/i, buat() {
            const kubah = new THREE.Mesh(new THREE.SphereGeometry(.058, 28, 14, 0, PI * 2, PI / 2, PI / 2), warna('#1d2530', .08, { metalness: .3, transparent: true, opacity: .8 }));
            kubah.position.y = .07;
            const lensa = tabung(B.hitam, .016, .03, 0, .035, .012), kaca = tabung(warna('#3a6ea5', .05, { metalness: .6 }), .01, .003, 0, .033, .012);
            [lensa, kaca].forEach(m => { m.rotation.x = .9; });
            return grup(tabung(B.putih, .075, .025, 0, .085), tabung(B.putih, .064, .018, 0, .067, 0, .068), lensa, kaca, kubah,
                tabung(warna('#e23b3b', .3, { emissive: '#ff2a2a', emissiveIntensity: 1 }), .005, .003, .05, .082, .045));
        },
    },
    access_point: {
        // Access point Wi-Fi tempel plafon: piringan putih tipis dengan lampu status
        nama: 'Access point Wi-Fi', ukuran: [.22, .045, .22], plafon: true, cari: /access.?point|wi-?fi|hotspot|\bunifi\b|\bap\b.*(tp.?link|ruijie|aruba|cisco|mikrotik)/i, buat() {
            return grup(tabung(B.putih, .11, .036, 0, .009, 0, .1), tabung(B.putih, .1, .009, 0, 0, 0, .085),
                tabung(warna('#4fd1ff', .3, { emissive: '#22b8ff', emissiveIntensity: 1.2 }), .012, .002, 0, -.001));
        },
    },
    proyektor: {
        nama: 'Proyektor', ukuran: [.34, .6, .28], plafon: true, cari: /^(?!.*(layar|screen)).*(proyektor|projector|infocus|\blcd\b)/i, buat() {
            const lensa = tabung(B.hitam, .04, .04, 0, .06, .14);
            lensa.rotation.x = PI / 2;
            return grup(kotak(B.putih, .34, .11, .27, 0, 0, 0, .02), lensa, tabung(B.logam, .02, .49, 0, .11));
        },
    },
    tv: {
        nama: 'TV', ukuran: [1.25, .72, .06], dinding: 1.25, cari: /\btv\b|televisi|smart/i,
        buat: () => grup(kotak(B.hitam, 1.25, .72, .05, 0, 0, 0, .01), kotak(B.layar, 1.22, .68, .004, 0, .022, .025)),
    },
    layar_proyektor: {
        // Layar gulung tempel dinding: kotak gulungan di atas, kain putih bertepi hitam, batang pemberat & tali tarik di bawah
        nama: 'Layar proyektor', ukuran: [2.1, 1.75, .1], dinding: 1.05, cari: /layar|screen/i, buat() {
            const kain = warna('#f4f5f4', .92);
            return grup(
                kotak(B.putih, 2.02, .09, .09, 0, 1.66, 0, .03), kotak(B.abu, .04, .1, .1, -1.03, 1.655), kotak(B.abu, .04, .1, .1, 1.03, 1.655),
                kotak(B.logam, .06, .05, .03, -.8, 1.68, -.045), kotak(B.logam, .06, .05, .03, .8, 1.68, -.045),
                kotak(kain, 1.96, 1.52, .006, 0, .14, .005), kotak(B.hitam, 1.96, .12, .004, 0, 1.54, .01),
                kotak(B.hitam, .04, 1.4, .004, -.96, .14, .01), kotak(B.hitam, .04, 1.4, .004, .96, .14, .01), kotak(B.hitam, 1.96, .04, .004, 0, .14, .01),
                kotak(B.abu, 2, .035, .03, 0, .1, .006, .01), tabung(B.hitam, .006, .07, 0, .03, .02), tabung(B.hitam, .015, .03, 0, .01, .02));
        },
    },
    ac: {
        nama: 'AC', ukuran: [.9, .3, .22], dinding: 2.65, cari: /\bac\b|air.?cond/i,
        buat: () => grup(kotak(B.putih, .9, .3, .21, 0, 0, 0, .04), kotak(B.abu, .8, .02, .1, 0, .012, .06), kotak(B.layar, .05, .015, .003, .33, .1, .105)),
    },
    kipas_dinding: {
        // Kipas tempel: pelat & lengan di dinding, rumah motor, 3 baling-baling di dalam kerangka bundar, menghadap ruangan
        nama: 'Kipas dinding', ukuran: [.44, .5, .4], dinding: 2.45, cari: /kipas.*(dinding|tembok|wall)|wall.?fan/i, buat() {
            const bilah = warna('#8ec5e8', .35), motor = tabung(B.putih, .065, .14, 0, .23, -.03), pusat = tabung(B.putih, .035, .04, 0, .28, .09);
            [motor, pusat].forEach(m => { m.rotation.x = PI / 2; });
            const cincin = (r, z, t = .006) => { const m = new THREE.Mesh(new THREE.TorusGeometry(r, t, 8, 48), B.putih); m.position.set(0, .3, z); return m; };
            const baling = [0, 1, 2].map(i => {
                const b = new THREE.Mesh(new THREE.BoxGeometry(.085, .16, .005), bilah);
                b.position.y = .1;
                b.rotation.y = .35;
                const g = grup(b);
                g.position.set(0, .3, .095);
                g.rotation.z = i * PI * 2 / 3;
                return g;
            });
            const jari = [0, 1, 2, 3, 4, 5].map(i => { const j = new THREE.Mesh(new THREE.BoxGeometry(.004, .4, .004), B.putih); j.position.set(0, .3, .145); j.rotation.z = i * PI / 6; return j; });
            return grup(kotak(B.putih, .1, .14, .02, 0, .2, -.19, .01), kotak(B.putih, .04, .04, .1, 0, .25, -.14, .01), motor, pusat,
                cincin(.2, .07, .009), cincin(.2, .14, .008), cincin(.13, .145), cincin(.07, .145), ...jari, ...baling);
        },
    },
    speaker: {
        nama: 'Speaker dinding', ukuran: [.22, .34, .2], dinding: 2.3, cari: /speaker|spiker|pengeras.*suara|\btoa\b/i, buat() {
            const kerucut = (r, y) => { const m = tabung(B.abu, r, .012, 0, y - .006, .1); m.rotation.x = PI / 2; return m; };
            return grup(kotak(B.logam, .08, .12, .02, 0, .11, -.09), kotak(B.hitam, .22, .34, .18, 0, 0, .005, .015),
                kotak(warna('#2b2f36', .95), .2, .3, .004, 0, .02, .095), kerucut(.075, .12), kerucut(.03, .12), kerucut(.025, .26), kotak(B.logam, .05, .012, .003, 0, .035, .098));
        },
    },
    kipas: { nama: 'Kipas angin', ph: 'ceiling_fan', ukuran: [1.46, .52, 1.46], plafon: true, cari: /kipas/i },
    jam: { nama: 'Jam dinding', ph: 'wall_clock', ukuran: [.32, .32, .05], dinding: 2.4, cari: /\bjam\b/i },
    apar: { nama: 'APAR', ph: 'korean_fire_extinguisher_01', ukuran: [.24, .55, .31], cari: /apar|pemadam/i },
    tanaman: { nama: 'Tanaman hias', ph: 'potted_plant_04', ukuran: [.17, .27, .19], atas: true, cari: /tanaman|pot\b/i },
    tempat_sampah: {
        nama: 'Tempat sampah', ukuran: [.3, .38, .3], cari: /sampah/i,
        buat: () => grup(tabung(warna('#2f7d4f', .5), .15, .35, 0, 0, 0, .115), tabung(warna('#25633f', .5), .157, .025, 0, .345)),
    },
    lain: {
        nama: 'Barang lain (kardus)', ukuran: [.5, .4, .4],
        buat: () => grup(kotak(warna('#b98a58', .9), .5, .4, .4, 0, 0, 0, .008), kotak(warna('#d8c39a', .6), .502, .004, .06, 0, .399), kotak(warna('#d8c39a', .6), .06, .1, .003, 0, .3, .2)),
    },
};

export const jenisDari = nama => Object.keys(KATALOG).find(j => KATALOG[j].cari?.test(nama)) ?? 'lain';

/* ---------- Pemuatan model ---------- */

const PH = 'https://dl.polyhaven.org/file/ph-assets/';
const BIN_8K = /metal_office_desk|potted_plant_04|steel_frame_shelves_01|korean_fire_extinguisher_01/;
const pengelola = new THREE.LoadingManager();
pengelola.setURLModifier(u => u
    .replace(/gltf\/1k\/(\w+)\/textures\//, 'jpg/1k/$1/')
    .replace(/gltf\/1k\/(\w+)\/(\w+\.bin)$/, (_, n, f) => `gltf/${BIN_8K.test(n) ? 8 : 4}k/${n}/${f}`));
const pemuat = new GLTFLoader(pengelola);
const model = new Map();

/** Bentuk sederhana bila model tidak bisa diunduh. */
function bentukCadangan({ ukuran: [p, t, l], alas }) {
    if (!alas) return grup(kotak(B.kayu, p, t, l, 0, 0, 0, .02));
    const kaki = [[-1, -1], [1, -1], [1, 1], [-1, 1]].map(([x, z]) => kotak(B.logam, .03, alas - .03, .03, x * (p / 2 - .04), 0, z * (l / 2 - .04)));
    return grup(kotak(B.kayu, p, .03, l, 0, alas - .03), ...kaki);
}

async function muatModel(j) {
    const k = KATALOG[j];
    let isi;
    if (k.buat) return padukan(k.buat());
    try {
        isi = (await pemuat.loadAsync(`${PH}Models/gltf/1k/${k.ph}/${k.ph}_1k.gltf`)).scene;
    } catch {
        return padukan(bentukCadangan(k));
    }
    const akar = grup(isi);
    const batas = new THREE.Box3().setFromObject(akar), c = batas.getCenter(new THREE.Vector3());
    isi.position.sub(new THREE.Vector3(c.x, batas.min.y, c.z));
    akar.rotation.y = k.putar ?? 0;
    akar.scale.setScalar(k.ukuran[1] / (batas.max.y - batas.min.y)); // sebagian model memakai satuan lain
    return padukan(akar);
}

/* ---------- Kumpulan barang (instancing) ---------- */

/** Tinggi dasar barang di dalam ruangannya. */
export function tinggiDasar(b, semua) {
    const k = KATALOG[b.j];
    if (k.plafon) return TINGGI - k.ukuran[1];
    if (k.dinding) return k.dinding;
    if (!k.atas) return 0;
    let tinggi = 0;
    for (const m of semua) {
        const km = KATALOG[m.j];
        if (!km?.alas || m === b) continue;
        const dx = b.x - m.x, dz = b.z - m.z, c = Math.cos(m.r), s = Math.sin(m.r);
        if (Math.abs(dx * c - dz * s) <= km.ukuran[0] / 2 && Math.abs(dx * s + dz * c) <= km.ukuran[2] / 2) tinggi = Math.max(tinggi, km.alas);
    }
    return tinggi;
}

export class Perabot {
    constructor(panggung) {
        this.panggung = panggung;
        this.grup = new THREE.Group();
        this.mesh = new Map();
        this.benda = [];
        panggung.scene.add(this.grup);
    }

    /** benda: [{j, x, y, z, r}] dalam koordinat dunia. */
    atur(benda) {
        this.benda = benda.filter(b => KATALOG[b.j]);
        const per = Map.groupBy ? Map.groupBy(this.benda, b => b.j) : this.benda.reduce((m, b) => m.set(b.j, [...(m.get(b.j) ?? []), b]), new Map());
        this.mesh.forEach((daftar, j) => per.has(j) || daftar.forEach(m => { m.count = 0; m.visible = false; }));
        per.forEach((daftar, j) => this.#aturJenis(j, daftar));
        this.panggung.gambar();
    }

    #aturJenis(j, daftar) {
        const bagian = model.get(j);
        if (!bagian) {
            model.set(j, muatModel(j).then(hasil => { model.set(j, hasil); this.atur(this.benda); }));
            return;
        }
        if (bagian instanceof Promise) return;

        let mesh = this.mesh.get(j);
        if (!mesh || mesh[0].instanceMatrix.count < daftar.length) {
            mesh?.forEach(m => { this.grup.remove(m); m.dispose(); });
            mesh = bagian.map(({ geometry, material }) => {
                const m = new THREE.InstancedMesh(geometry, material, Math.ceil(daftar.length * 1.5));
                m.castShadow = m.receiveShadow = true;
                this.grup.add(m);
                return m;
            });
            this.mesh.set(j, mesh);
        }
        const o = new THREE.Object3D();
        mesh.forEach(m => {
            m.visible = true;
            m.count = daftar.length;
            m.userData.daftar = daftar;
            daftar.forEach((b, i) => {
                o.position.set(b.x, b.y ?? 0, b.z);
                o.rotation.y = b.r;
                o.updateMatrix();
                m.setMatrixAt(i, o.matrix);
            });
            m.instanceMatrix.needsUpdate = true;
            m.computeBoundingSphere();
        });
    }

    /** Barang di bawah penunjuk, atau null. */
    ambil(sinar) {
        const kena = sinar.intersectObjects(this.grup.children.filter(m => m.visible), false)[0];
        return kena ? { benda: kena.object.userData.daftar[kena.instanceId], jarak: kena.distance } : null;
    }
}

/* ---------- Panggung: kamera, cahaya, kontrol ---------- */

export function buatPanggung(el) {
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true });
    } catch {
        el.textContent = 'Browser ini tidak mendukung tampilan 3D (WebGL).';
        return null;
    }
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = .95;
    renderer.localClippingEnabled = true;
    el.append(renderer.domElement);

    const scene = new THREE.Scene();
    scene.background = new THREE.Color('#dfe7ee');
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), .04).texture;
    scene.environmentIntensity = .42;

    const camera = new THREE.PerspectiveCamera(42, 1, .1, 600);
    const kontrol = new OrbitControls(camera, renderer.domElement);
    Object.assign(kontrol, { enableDamping: true, dampingFactor: .08, maxPolarAngle: PI / 2 - .03, minDistance: 1.2, zoomToCursor: true });

    const matahari = new THREE.DirectionalLight('#fff0d6', 3);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(2048, 2048);
    matahari.shadow.bias = -.0004;
    matahari.shadow.normalBias = .02;
    scene.add(matahari, matahari.target);

    // Bayangan kontak halus hanya dihitung saat gambar diam, supaya gerakan tetap lancar
    const halus = new EffectComposer(renderer, new THREE.WebGLRenderTarget(1, 1, { type: THREE.HalfFloatType, samples: 4 }));
    const ao = new GTAOPass(scene, camera, 1, 1);
    ao.updateGtaoMaterial({ radius: .45, distanceExponent: 1.4, thickness: 1, scale: 1.25, samples: 16 });
    halus.addPass(new RenderPass(scene, camera));
    halus.addPass(ao);
    halus.addPass(new OutputPass());

    let perlu = true, diam = 0;
    const p = {
        ao: true, el, renderer, scene, camera, kontrol,
        gambar() { perlu = true; },
        /** Arahkan cahaya & bayangan ke area berjari-jari r di sekitar pusat. */
        sinari(pusat, r, arah = new THREE.Vector3(-.55, 1.15, -.7)) {
            matahari.target.position.copy(pusat);
            matahari.position.copy(pusat).addScaledVector(arah, r * 1.6);
            Object.assign(matahari.shadow.camera, { left: -r, right: r, top: r, bottom: -r, near: .1, far: r * 5 });
            matahari.shadow.camera.updateProjectionMatrix();
            perlu = true;
        },
        pandang(posisi, sasaran) {
            camera.position.copy(posisi);
            kontrol.target.copy(sasaran);
            kontrol.update();
            perlu = true;
        },
        sinar(e) {
            const k = renderer.domElement.getBoundingClientRect(), r = new THREE.Raycaster();
            r.setFromCamera(new THREE.Vector2((e.clientX - k.left) / k.width * 2 - 1, 1 - (e.clientY - k.top) / k.height * 2), camera);
            return r;
        },
        /** Langit dan cahaya luar ruangan dari foto 360° (Poly Haven, CC0). */
        async langit() {
            try {
                const t = await new HDRLoader().loadAsync(`${PH}HDRIs/hdr/1k/kloofendal_43d_clear_puresky_1k.hdr`);
                t.mapping = THREE.EquirectangularReflectionMapping;
                scene.background = t;
                scene.environment = pmrem.fromEquirectangular(t).texture;
                scene.environmentIntensity = .7;
                perlu = true;
            } catch { /* tetap memakai latar polos */ }
        },
    };
    kontrol.addEventListener('change', p.gambar);
    pengelola.onLoad = p.gambar;
    THREE.DefaultLoadingManager.onLoad = p.gambar;
    const ukur = () => {
        const { clientWidth: w, clientHeight: h } = el;
        if (!w || !h) return;
        renderer.setSize(w, h);
        halus.setPixelRatio(renderer.getPixelRatio());
        halus.setSize(w, h);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        perlu = true;
    };
    ukur();
    new ResizeObserver(ukur).observe(el);
    renderer.setAnimationLoop(() => {
        kontrol.update();
        if (perlu) {
            perlu = false;
            diam = performance.now();
            p.sebelumGambar?.();
            renderer.render(scene, camera);
        } else if (p.ao && diam && performance.now() - diam > 180) {
            diam = 0;
            halus.render();
        }
    });
    return p;
}

/* ---------- Ruangan ---------- */

export function buatLantai(p, l) {
    const g = new THREE.PlaneGeometry(p, l).rotateX(-PI / 2), uv = g.attributes.uv;
    for (let i = 0; i < uv.count; i++) uv.setXY(i, uv.getX(i) * p / 1.6, uv.getY(i) * l / 1.6);
    const m = new THREE.Mesh(g, B.lantai);
    m.receiveShadow = true;
    return m;
}

/** UV kotak dalam meter dan bersambung antar kotak, supaya tekstur dinding tidak melar. */
function uvMeter(m) {
    const { width: p, height: t, depth: l } = m.geometry.parameters, uv = m.geometry.attributes.uv, { x, y, z } = m.position;
    const ukuran = [[l, t, z - l / 2, y - t / 2], [l, t, z - l / 2, y - t / 2], [p, l, x - p / 2, z - l / 2], [p, l, x - p / 2, z - l / 2], [p, t, x - p / 2, y - t / 2], [p, t, x - p / 2, y - t / 2]];
    for (let i = 0; i < uv.count; i++) {
        const [a, b, da, db] = ukuran[Math.floor(i / 4)];
        uv.setXY(i, uv.getX(i) * a + da, uv.getY(i) * b + db);
    }
    return m;
}

/** Dinding sepanjang sumbu x, sisi dalam menghadap +z. bukaan: [{x, pintu?: true}] (jendela bila bukan pintu).
 *  bahan: ganti dinding, dindingBawah, atau kaca bawaan, mis. warna gedung. */
export function buatDinding(panjang, bukaan = [], dua = false, bahan = {}) {
    const g = new THREE.Group(), T = .14, BAWAH = 1.1, Bh = { ...B, ...bahan };
    const isi = (x1, x2, y1, y2) => {
        if (x2 - x1 < .01) return;
        const x = (x1 + x2) / 2, w = x2 - x1;
        if (y1 < BAWAH) g.add(uvMeter(kotak(Bh.dindingBawah, w, Math.min(y2, BAWAH) - y1, T, x, y1)));
        if (y2 > BAWAH) g.add(uvMeter(kotak(Bh.dinding, w, y2 - Math.max(y1, BAWAH), T, x, Math.max(y1, BAWAH))));
        if (y1 === 0) (dua ? [1, -1] : [1]).forEach(s => g.add(kotak(B.plint, w, .1, .015, x, 0, s * (T / 2 + .006))));
    };
    let kiri = -panjang / 2;
    [...bukaan].sort((a, b) => a.x - b.x).forEach(({ x, pintu }) => {
        const w = pintu ? 1 : 1.5, y1 = pintu ? 0 : 1.1, y2 = pintu ? 2.15 : 2.5;
        isi(kiri, x - w / 2, 0, TINGGI);
        isi(x - w / 2, x + w / 2, y2, TINGGI);
        if (!pintu) isi(x - w / 2, x + w / 2, 0, y1);
        const t = y2 - y1;
        g.add(kotak(B.kusen, .06, t, T + .04, x - w / 2 + .03, y1), kotak(B.kusen, .06, t, T + .04, x + w / 2 - .03, y1), kotak(B.kusen, w, .06, T + .04, x, y2 - .06));
        if (pintu) {
            g.add(kotak(B.pintu, w - .12, t - .06, .045, x), kotak(B.logam, .03, .14, .12, x + w / 2 - .16, 1));
        } else {
            g.add(kotak(B.kusen, w + .1, .05, T + .1, x, y1), kotak(B.kusen, .05, t, .07, x, y1), kotak(B.kusen, w, .04, .07, x, y1 + t * .7), kotak(Bh.kaca, w - .1, t - .1, .015, x, y1 + .05));
        }
        kiri = x + w / 2;
    });
    isi(kiri, panjang / 2, 0, TINGGI);
    return g;
}

/** Letak jendela (dan pintu di awal) yang muat pada dinding sepanjang p. */
export function bukaanDinding(p, pintu) {
    const awal = -p / 2 + (pintu ? 1.7 : .4), ruang = p / 2 - .4 - awal, n = Math.max(0, Math.floor(ruang / 2));
    const hasil = Array.from({ length: n }, (_, i) => ({ x: awal + ruang * (i + .5) / n }));
    return pintu ? [{ x: -p / 2 + .95, pintu: true }, ...hasil] : hasil;
}

/* ---------- Pintu & sekat ----------
   Pintu: {s: sisi dinding, t: letak tengahnya sepanjang dinding (koordinat z untuk sisi 0/1, x untuk sisi 2/3)}.
   Sisi: 0 = -x (papan tulis), 1 = +x, 2 = -z, 3 = +z (koridor).
   Sekat: {s: 0 = dinding sejajar z di x = v (membagi panjang), 1 = sejajar x di z = v (membagi lebar), t?: letak pintunya}. */

export const SISI = ['Dinding depan (papan tulis)', 'Dinding belakang', 'Dinding samping', 'Dinding koridor'];
const LEBAR_PINTU = 1;
const batasi = (v, b) => Math.max(-Math.max(b, 0), Math.min(Math.max(b, 0), v));
export const panjangSisi = (s, p, l) => s < 2 ? l : p;
export const pintuBawaan = p => [{ s: 3, t: p / 2 - .95 }];

/** Tata letak lama belum menyimpan pintu & sekat: pakai pintu bawaan di dinding koridor. */
export function lengkapi(t) {
    t.pintu ??= pintuBawaan(t.panjang);
    t.sekat ??= [];
    t.buka ??= [];
    return t;
}

/** Letak & arah pintu di dunia; arah r menghadap ke dalam ruangan. */
export const letakPintu = ({ s, t }, p, l) => [{ x: -p / 2, z: t, r: PI / 2 }, { x: p / 2, z: t, r: -PI / 2 }, { x: t, z: -l / 2, r: 0 }, { x: t, z: l / 2, r: PI }][s];

/** Jaga pintu tetap di dindingnya. false bila bertumpuk dengan pintu lain di dinding yang sama. */
export function pasPintu(o, semua, p, l) {
    o.t = batasi(o.t, panjangSisi(o.s, p, l) / 2 - .6);
    return semua.every(q => q === o || q.s !== o.s || Math.abs(q.t - o.t) >= LEBAR_PINTU + .15);
}

/** Letak kosong untuk pintu baru di sisi s, dari tengah ke tepi. */
export function tempatPintu(s, semua, p, l) {
    const b = panjangSisi(s, p, l) / 2 - .6;
    for (let i = 0; i <= b * 8; i++) {
        const o = { s, t: (i % 2 ? -1 : 1) * Math.ceil(i / 2) * .25 };
        if (Math.abs(o.t) <= b && pasPintu(o, semua, p, l)) return o;
    }
    return null;
}

/** Jaga sekat (dan pintunya) di dalam ruangan. */
export function pasSekat(o, p, l) {
    o.v = batasi(o.v, (o.s ? l : p) / 2 - .4);
    if (o.t != null) o.t = batasi(o.t, (o.s ? p : l) / 2 - .6);
    return o;
}

/** Jendela di sela pintu sepanjang dinding n (koordinat lokal dinding). */
function jendelaDiSela(n, pintu) {
    const hasil = [];
    let a = -n / 2 + .4;
    [...pintu, n / 2 + .35].sort((x, y) => x - y).forEach(x => {
        const g = x - .75 - a, k = Math.max(0, Math.floor(g / 2));
        for (let i = 0; i < k; i++) hasil.push({ x: a + g * (i + .5) / k });
        a = x + .75;
    });
    return hasil;
}

/** Ruangan tunggal. Dinding yang membelakangi kamera disembunyikan lewat sembunyikan(camera).
 *  userData.pintu: kotak tak terlihat untuk memilih pintu, userData.sekat: dinding sekat, userData.dinding: 4 dinding keliling.
 *  buka: sisi dinding keliling yang dihapus (ruang terbuka); pintu di sisi itu tidak digambar. */
export function buatKamar(p, l, { pintu = pintuBawaan(p), sekat = [], buka = [] } = {}) {
    pintu = pintu.filter(o => !buka.includes(o.s));
    const g = grup(buatLantai(p, l));
    const alas = kotak(B.beton, p + .28, .2, l + .28, 0, -.205);
    alas.receiveShadow = true;
    g.add(alas);
    // Arah lokal dinding berlawanan dengan sumbu dunia pada sisi 0 dan 3
    const lokal = (s, t) => (s === 1 || s === 2 ? 1 : -1) * t;
    const dinding = [[l + .28, -p / 2, 0, PI / 2], [l + .28, p / 2, 0, -PI / 2], [p, 0, -l / 2, 0], [p, 0, l / 2, PI]].map(([panjang, x, z, r], s) => {
        const di = pintu.filter(o => o.s === s).map(o => lokal(s, o.t));
        const d = buka.includes(s) ? new THREE.Group() : jadikanMesh(buatDinding(panjang, [...di.map(x => ({ x, pintu: true })), ...(s > 1 ? jendelaDiSela(panjang, di) : [])]), false);
        const arah = new THREE.Vector3(Math.sin(r), 0, Math.cos(r));
        d.position.set(x, 0, z).addScaledVector(arah, -.07);
        d.rotation.y = r;
        Object.assign(d.userData, { arah, sisi: s, hapus: buka.includes(s), panjang });
        g.add(d);
        return d;
    });
    g.userData.dinding = dinding;
    g.userData.pintu = pintu.map(o => {
        const { x, z, r } = letakPintu(o, p, l), m = new THREE.Mesh(new THREE.BoxGeometry(LEBAR_PINTU, 2.15, .3), B.kusen);
        m.position.set(x, 1.075, z);
        m.rotation.y = r;
        m.visible = false;
        m.userData = { pintu: o, dinding: dinding[o.s] };
        g.add(m);
        return m;
    });
    g.userData.sekat = sekat.map(o => {
        const d = jadikanMesh(buatDinding(o.s ? p : l, o.t == null ? [] : [{ x: o.s ? o.t : -o.t, pintu: true }], true));
        d.position.set(o.s ? 0 : o.v, 0, o.s ? o.v : 0);
        d.rotation.y = o.s ? 0 : PI / 2;
        d.userData.sekat = o;
        g.add(d);
        return d;
    });
    g.userData.sembunyikan = camera => dinding.forEach(d => { d.visible = !d.userData.hapus && camera.position.clone().sub(d.position).dot(d.userData.arah) > 0; });
    return g;
}

/** Barang dinding hanya terlihat dari sisi depan, mengikuti dinding yang disembunyikan. */
export const tampakDari = (b, camera) => !KATALOG[b.j].dinding || (camera.position.x - b.x) * Math.sin(b.r) + (camera.position.z - b.z) * Math.cos(b.r) > 0;

/** Tempelkan barang dinding ke dinding atau sekat terdekat (dinding yang dihapus dilewati); barang lain dijaga tetap di dalam ruangan. */
export function rapikan(b, p, l, sekat = [], buka = []) {
    const k = KATALOG[b.j];
    if (k.dinding) {
        // Muka dinding: x = tegak lurus sumbu x, v = letaknya, n = arah hadapnya
        const muka = [{ x: true, v: -p / 2, n: 1 }, { x: true, v: p / 2, n: -1 }, { x: false, v: -l / 2, n: 1 }, { x: false, v: l / 2, n: -1 },
            ...sekat.flatMap(o => [-1, 1].map(n => ({ x: !o.s, v: o.v + n * .07, n })))].filter((m, i) => i > 3 || !buka.includes(i));
        let pilih = muka[0] ?? { x: true, v: -p / 2, n: 1 }, dekat = Infinity;
        muka.forEach(m => {
            const jarak = ((m.x ? b.x : b.z) - m.v) * m.n; // negatif = di belakang muka ini
            if (jarak > -.3 && Math.abs(jarak) < dekat) [pilih, dekat] = [m, Math.abs(jarak)];
        });
        const d = k.ukuran[2] / 2 + .005, tepi = k.ukuran[0] / 2 + .05;
        b.r = pilih.x ? pilih.n * PI / 2 : pilih.n > 0 ? 0 : PI;
        if (pilih.x) [b.x, b.z] = [pilih.v + pilih.n * d, batasi(b.z, l / 2 - tepi)];
        else [b.z, b.x] = [pilih.v + pilih.n * d, batasi(b.x, p / 2 - tepi)];
        return b;
    }
    const c = Math.abs(Math.cos(b.r)), s = Math.abs(Math.sin(b.r));
    const tx = Math.max(0, p / 2 - (k.ukuran[0] * c + k.ukuran[2] * s) / 2), tz = Math.max(0, l / 2 - (k.ukuran[0] * s + k.ukuran[2] * c) / 2);
    b.x = Math.max(-tx, Math.min(tx, b.x));
    b.z = Math.max(-tz, Math.min(tz, b.z));
    return b;
}

/** Perabot umum menurut jenis dan nama ruangan, untuk ruangan yang belum punya inventaris. Tidak terhubung ke data inventaris. */
function isiBawaan(jenis, nama = '') {
    const isi = (...daftar) => daftar.map(([n, jumlah]) => ({ nama: n, jumlah }));
    if (/toilet|wc|kantin|gudang|ibadah|musholl?a|masjid/i.test(nama)) return [];
    if (/komputer|multimedia|\btik\b/i.test(nama)) return isi(['Komputer', 20], ['Kursi siswa', 20], ['AC', 2]);
    if (/bahasa/i.test(nama)) return isi(['Meja siswa', 24], ['Kursi siswa', 24], ['TV', 1], ['AC', 1]);
    if (jenis === 'lab') return isi(['Meja siswa', 16], ['Kursi siswa', 16], ['Mikroskop', 8], ['Torso', 1], ['Lemari', 2]);
    if (jenis === 'perpustakaan') return isi(['Rak buku', 6], ['Meja siswa', 12], ['Kursi siswa', 12]);
    if (/kepala/i.test(nama)) return isi(['Meja kerja', 1], ['Kursi', 1], ['Sofa', 1], ['Lemari', 1]);
    if (/guru/i.test(nama)) return isi(['Meja guru', 8], ['Kursi', 8], ['Lemari', 2]);
    if (/tata usaha|\btu\b|administrasi/i.test(nama)) return isi(['Meja kerja', 3], ['Kursi', 3], ['Komputer', 2], ['Printer', 1], ['Lemari', 2]);
    if (/uks/i.test(nama)) return isi(['Meja kerja', 1], ['Kursi', 1], ['Lemari', 1]);
    if (jenis === 'kelas') return isi(['Meja siswa', 32], ['Kursi siswa', 32], ['Meja guru', 1], ['Kipas angin', 2], ['Jam dinding', 1]);
    return [];
}

/** Susunan awal dari data inventaris: meja & kursi berbaris menghadap papan tulis. Tanpa inventaris: perabot umum ruangannya. */
export function susunOtomatis({ jenis, nama, inventaris }) {
    if (!inventaris.length) inventaris = isiBawaan(jenis, nama);
    const unit = inventaris.flatMap(i => Array.from({ length: Math.min(i.jumlah, 60) }, () => ({ j: jenisDari(i.nama), i: i.id })));
    const ambil = saring => unit.filter(u => saring(KATALOG[u.j], u.j));
    const kursi = ambil((k, j) => j.startsWith('kursi')), atas = ambil(k => k.atas), plafon = ambil(k => k.plafon), dinding = ambil(k => k.dinding);
    const kantor = jenis === 'kantor', meja = ambil((k, j) => j === (kantor ? 'meja_guru' : 'meja_siswa'));
    const besar = unit.filter(u => ![kursi, atas, plafon, dinding, meja].some(d => d.includes(u)));

    const n = Math.max(meja.length, kursi.length, atas.length), [dx, dz] = kantor ? [1.9, 2.1] : [1.2, .98];
    let p = kantor ? 6 : 9, l = kantor ? 5 : 8;
    const muat = () => [Math.floor((p - (kantor ? 1.5 : 2.6)) / dx), Math.floor((l - .7) / dz)];
    while (muat()[0] * muat()[1] < n && p < 30) p - l > 3 ? l++ : p++;
    const kolom = Math.max(1, muat()[1]), benda = [], taruh = (u, x, z, r) => benda.push(rapikan({ ...u, x, z, r }, p, l));

    for (let i = 0; i < n; i++) {
        const isiBaris = Math.min(kolom, n - Math.floor(i / kolom) * kolom);
        const x = -p / 2 + (kantor ? 1.3 : 2.4) + Math.floor(i / kolom) * dx, z = (i % kolom - (isiBaris - 1) / 2) * dz;
        // Barang di atas meja tetap butuh meja walau mejanya belum tercatat
        if (meja[i] || atas[i]) taruh(meja[i] ?? { j: kantor ? 'meja_guru' : 'meja_siswa' }, x, z, -PI / 2);
        if (kursi[i] || (atas[i] && /komputer|laptop/.test(atas[i].j)) || (kantor && atas[i])) taruh(kursi[i] ?? { j: 'kursi_siswa' }, x + (kantor ? .65 : .5), z, -PI / 2);
        if (atas[i]) taruh(atas[i], x, z, PI / 2);
    }
    let z = -l / 2 + .2, x = p / 2;
    besar.forEach(u => {
        const [w, , d] = KATALOG[u.j].ukuran;
        if (z + w > l / 2) { z = -l / 2 + .2; x -= 1; }
        taruh(u, x - d / 2 - .03, z + w / 2, -PI / 2);
        z += w + .1;
    });
    if (['kelas', 'lab'].includes(jenis) && !dinding.some(u => u.j === 'papan_tulis')) taruh({ j: 'papan_tulis' }, -p / 2, 0, 0);
    dinding.forEach((u, i) => u.j === 'papan_tulis' ? taruh(u, -p / 2, i * 2.5, 0) : u.j === 'ac' ? taruh(u, (i - 1) * 1.5, -l / 2, 0)
        : u.j === 'layar_proyektor' ? taruh(u, -p / 2, -2.5, 0)
        // Kipas dinding di dinding samping, speaker di sudut depan kelas
        : u.j === 'kipas_dinding' ? taruh(u, (i % 2 ? -1 : 1) * p / 4, -l / 2, 0)
        : u.j === 'speaker' ? taruh(u, -p / 2, (i % 2 ? -1 : 1) * l / 2, 0)
        : taruh(u, -p / 2, (i % 2 ? -1 : 1) * (1.9 + i * .5), 0));
    // Proyektor diarahkan ke layar bila ada
    const layar = benda.find(b => b.j === 'layar_proyektor');
    // CCTV di sudut belakang menghadap ke depan ruangan, access point di tengah plafon (di antara kipas)
    let cctv = 0, ap = 0;
    plafon.forEach((u, i) => u.j === 'proyektor' ? taruh(u, -p / 2 + 2.6, (layar?.z ?? 0) + i * .6, -PI / 2)
        : u.j === 'cctv' ? (k => taruh(u, p / 2 - .25 - Math.floor(k / 2) * 1.5, (k % 2 ? -1 : 1) * (l / 2 - .25), k % 2 ? -PI / 4 : -PI * 3 / 4))(cctv++)
        : u.j === 'access_point' ? (k => taruh(u, .5 + (k % 2 ? -1 : 1) * Math.ceil(k / 2) * p / 4, 0, 0))(ap++)
        : taruh(u, (i % 3 - 1) * p / 4 + .5, (Math.floor(i / 3) % 2 - .5) * l / 3, 0));
    return { panjang: p, lebar: l, benda: benda.slice(0, 600) };
}

/** Tata letak tersimpan, atau susunan otomatis bila belum pernah ditata. */
export const tataLetak = r => lengkapi(r.tata_letak ? structuredClone(r.tata_letak) : susunOtomatis(r));

/* ---------- Bahan luar gedung ---------- */

/** Bahan bertekstur foto (Poly Haven, CC0). UV geometri harus dalam meter; satu ulangan = ukuran meter. */
const teksturFoto = new Map();
export function bahanFoto(nama, ukuran, dasar) {
    const pemuatTekstur = new THREE.TextureLoader();
    const t = (jenis, srgb) => {
        const k = [nama, jenis, ukuran].join();
        if (teksturFoto.has(k)) return teksturFoto.get(k);
        const x = pemuatTekstur.load(`${PH}Textures/jpg/1k/${nama}/${nama}_${jenis}_1k.jpg`);
        teksturFoto.set(k, x);
        x.wrapS = x.wrapT = THREE.RepeatWrapping;
        x.repeat.setScalar(1 / ukuran);
        x.anisotropy = 8;
        if (srgb) x.colorSpace = THREE.SRGBColorSpace;
        return x;
    };
    return new THREE.MeshStandardMaterial({ map: t('diff', true), normalMap: t('nor_gl'), roughness: .9, ...dasar });
}
export { B as BAHAN, kotak, tabung, grup };
