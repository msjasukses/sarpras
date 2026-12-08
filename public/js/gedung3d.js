// Membangun gedung 3D dari denah peta: dinding, lantai, koridor, tangga, dan atap mengikuti bentuk denah.
// Titik denah dalam meter [x, z]; lingkaran luar searah positif sehingga bagian dalam ada di kiri setiap sisi.
import * as Kerangka from 'https://cdn.jsdelivr.net/npm/straight-skeleton@1.1.0/+esm';
import { THREE, BAHAN, TINGGI, bahanFoto, buatDinding, bukaanDinding, grup, jadikanMesh, kotak } from 'sarpras3d';

export const TL = TINGGI + .25; // tinggi per lantai
const KORIDOR = 2, TANGGA = 3, TERITIS = .8;

/* ---------- Geometri denah ---------- */

const kurang = (a, b) => [a[0] - b[0], a[1] - b[1]];
const titikKali = (a, b) => a[0] * b[0] + a[1] * b[1];
const silang = (a, b) => a[0] * b[1] - a[1] * b[0];
const panjang = a => Math.hypot(a[0], a[1]);
const satuan = a => { const n = panjang(a) || 1; return [a[0] / n, a[1] / n]; };
const tengah = (a, b) => [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
const sisi = r => r.map((p, i) => [p, r[(i + 1) % r.length]]);
const luas = r => sisi(r).reduce((n, [a, b]) => n + silang(a, b), 0) / 2;
const searah = (r, positif) => (luas(r) > 0) === positif ? r : [...r].reverse();

/** Buang titik ganda dan titik yang hampir segaris. */
function bersihkan(r, toleransi = .12) {
    let hasil = [...r];
    for (let i = 0; i < hasil.length && hasil.length > 3;) {
        const a = hasil.at(i - 1), b = hasil[i], c = hasil[(i + 1) % hasil.length], ac = kurang(c, a);
        if (panjang(kurang(b, a)) < toleransi || Math.abs(silang(satuan(ac), kurang(b, a))) < toleransi && titikKali(kurang(b, a), kurang(c, b)) > 0) {
            hasil.splice(i, 1);
            i = Math.max(0, i - 1);
        } else i++;
    }
    return hasil;
}

/** Pisahkan halaman tengah yang tersambung ke tepi luar (lihat Peta3D.daftarDenah). */
function pisahLubang(r) {
    const sama = (a, b) => panjang(kurang(a, b)) < .01, lubang = [];
    for (let ulang = 0; ulang < 20; ulang++) {
        let ketemu = false;
        for (let a = 0; a < r.length && !ketemu; a++) {
            for (let b = a + 4; b < r.length; b++) {
                if (!sama(r[a], r[b]) || !sama(r[a + 1], r[b - 1])) continue;
                lubang.push(r.slice(a + 1, b - 1));
                r = [...r.slice(0, a + 1), ...r.slice(b + 1)];
                ketemu = true;
                break;
            }
        }
        if (!ketemu) break;
    }
    return { luar: r, lubang };
}

function diDalam(p, cincin) {
    let dalam = false;
    cincin.forEach(r => sisi(r).forEach(([a, b]) => {
        if ((a[1] > p[1]) !== (b[1] > p[1]) && p[0] < (b[0] - a[0]) * (p[1] - a[1]) / (b[1] - a[1]) + a[0]) dalam = !dalam;
    }));
    return dalam;
}

const jarakSisi = (p, a, b) => {
    const ab = kurang(b, a), t = Math.max(0, Math.min(1, titikKali(kurang(p, a), ab) / titikKali(ab, ab)));
    return panjang(kurang(p, [a[0] + ab[0] * t, a[1] + ab[1] * t]));
};
const diTepi = (p, cincin) => cincin.some(r => sisi(r).some(([a, b]) => jarakSisi(p, a, b) < .2));

/** Potong poligon cembung: sisakan titik dengan p·n <= d. */
function potong(r, n, d) {
    const hasil = [];
    sisi(r).forEach(([a, b]) => {
        const da = titikKali(a, n) - d, db = titikKali(b, n) - d;
        if (da <= 1e-6) hasil.push(a);
        if ((da < -1e-6 && db > 1e-6) || (da > 1e-6 && db < -1e-6)) hasil.push([a[0] + (b[0] - a[0]) * da / (da - db), a[1] + (b[1] - a[1]) * da / (da - db)]);
    });
    return hasil;
}

/** Belah denah (L, U, halaman tengah, dst.) menjadi sayap-sayap cembung. */
function belah(r, sisa = 40) {
    r = bersihkan(r, .05);
    if (r.length < 3 || Math.abs(luas(r)) < .5) return [];
    let pilih = null;
    r.forEach((b, i) => {
        const d1 = satuan(kurang(b, r.at(i - 1))), d2 = satuan(kurang(r[(i + 1) % r.length], b));
        if (silang(d1, d2) > -.12) return;
        [d1, [-d2[0], -d2[1]]].forEach(arah => sisi(r).forEach(([p, q], j) => {
            if (j === i || j === (i - 1 + r.length) % r.length) return;
            const e = kurang(q, p), det = silang(e, arah);
            if (det > -1e-6) return; // hanya sisi yang dilewati dari dalam ke luar
            const bp = kurang(p, b), t = silang(bp, e) / -det, s = silang(bp, arah) / -det;
            if (t > .05 && s > -1e-6 && s < 1 + 1e-6 && (!pilih || t < pilih.t)) pilih = { t, i, j, p: [b[0] + arah[0] * t, b[1] + arah[1] * t] };
        }));
    });
    if (!pilih || !sisa) return [r];
    const putar = (dari, sampai) => { const h = []; for (let k = dari; ; k = (k + 1) % r.length) { h.push(r[k]); if (k === sampai) return h; } };
    return [[...putar(pilih.i, pilih.j), pilih.p], [pilih.p, ...putar((pilih.j + 1) % r.length, pilih.i)]].flatMap(b => belah(b, sisa - 1));
}

/** Sambung lubang ke tepi luar lewat perpanjangan salah satu dindingnya, supaya hasil belahnya tetap siku. */
function sambung(luar, lubang) {
    return lubang.reduce((r, h) => {
        let baik = null;
        h.forEach((b, i) => {
            const arah = satuan(kurang(b, h.at(i - 1)));
            sisi(r).forEach(([p, q], j) => {
                const e = kurang(q, p), det = silang(e, arah);
                if (det > -1e-6) return;
                const bp = kurang(p, b), t = silang(bp, e) / -det, s = silang(bp, arah) / -det;
                if (t > .05 && s >= 0 && s <= 1 && (!baik || t < baik.t)) baik = { t, i, j, p: [b[0] + arah[0] * t, b[1] + arah[1] * t] };
            });
        });
        return baik ? [...r.slice(0, baik.j + 1), baik.p, ...h.slice(baik.i), ...h.slice(0, baik.i + 1), baik.p, ...r.slice(baik.j + 1)] : r;
    }, luar);
}

/** Ukuran & arah sebuah sayap. v menghadap koridor; u sepanjang deretan ruangan. */
function ukurSayap(r, cincin, hadap) {
    let baik = null;
    sisi(r).forEach(([a, b]) => {
        const u = satuan(kurang(b, a)), v = [-u[1], u[0]], rentang = n => { const s = r.map(p => titikKali(p, n)); return [Math.min(...s), Math.max(...s)]; };
        const [a0, a1] = rentang(u), [b0, b1] = rentang(v), l = (a1 - a0) * (b1 - b0);
        if (!baik || l < baik.l - .01) baik = { l, v: a1 - a0 >= b1 - b0 ? v : u, c: [u[0] * (a0 + a1) / 2 + v[0] * (b0 + b1) / 2, u[1] * (a0 + a1) / 2 + v[1] * (b0 + b1) / 2], w: Math.min(a1 - a0, b1 - b0), n: Math.max(a1 - a0, b1 - b0) };
    });
    const nilai = [baik.v, [-baik.v[0], -baik.v[1]]].map(v => {
        const terbuka = [-.45, -.35, -.25, -.15, -.05, .05, .15, .25, .35, .45].filter(k => {
            const maju = baik.w / 2 + .6, samping = k * baik.n;
            return !diDalam([baik.c[0] + v[0] * maju + v[1] * samping, baik.c[1] + v[1] * maju - v[0] * samping], cincin);
        });
        const luar = terbuka.length >= 4;
        // Utamakan sisi yang berhadapan dengan sayap lain, yaitu halaman tengah
        const halaman = [3, 6, 9, 12, 15, 20, 25, 30, 40].some(j => diDalam([baik.c[0] + v[0] * (baik.w / 2 + j), baik.c[1] + v[1] * (baik.w / 2 + j)], cincin));
        return { v, luar, skor: (luar ? 1e6 : 0) + (halaman ? 1e5 : 0) + titikKali(v, kurang(hadap, baik.c)) };
    }).sort((a, b) => b.skor - a.skor)[0];
    const { v, luar } = nilai, u = [v[1], -v[0]], s = n => r.map(p => titikKali(p, n));
    const a0 = Math.min(...s(u)), a1 = Math.max(...s(u)), b0 = Math.min(...s(v)), b1 = Math.max(...s(v));
    const koridor = luar && b1 - b0 >= 6.5 && a1 - a0 >= 5 ? KORIDOR : 0;
    return { r, u, v, a0, a1, b0, b1, koridor, putar: Math.atan2(v[0], v[1]), layak: b1 - b0 - koridor >= 2.5 && luas(r) >= 12 };
}

/** Ubah denah peta [[lng, lat], ...] menjadi meter [x, z] dari titik asal (x ke timur, z ke selatan). */
export function keMeter(denah, [lng, lat]) {
    const kx = 111320 * Math.cos(lat * Math.PI / 180);
    return denah.map(([x, y]) => [(x - lng) * kx, (lat - y) * 110574]);
}

/* ---------- Bahan & warna gedung ---------- */

export const WARNA_DINDING = '#efe6d2';

/**
 * Bahan luar sebuah gedung dari warnanya: {warna (aksen), warna_dinding, warna_atap}.
 * Dinding memakai tekstur plester; atap genteng tanah liat asli bila warna_atap kosong, selain itu genteng yang dicat.
 * atur(g) mengganti warnanya langsung tanpa membangun ulang gedung.
 */
export function bahanGedung(g = {}) {
    const dinding = bahanFoto('white_stucco', 2.5, { roughness: .95 });
    const dindingBawah = bahanFoto('white_stucco', 2.5, { roughness: .95 });
    const aksen = new THREE.MeshStandardMaterial({ roughness: .55 });
    const atap = bahanFoto('clay_roof_tiles_02', 2.6, { side: THREE.DoubleSide, roughness: .8 });
    const bubungan = new THREE.MeshStandardMaterial({ roughness: .85 });
    // Genteng dicat: tekstur dijadikan abu-abu lalu dikali warna pilihan, sehingga motif gentengnya tetap terlihat
    const dicat = { value: 0 };
    atap.onBeforeCompile = sh => {
        sh.uniforms.dicat = dicat;
        sh.fragmentShader = 'uniform float dicat;\n' + sh.fragmentShader.replace('#include <map_fragment>', `#include <map_fragment>
#ifdef USE_MAP
            diffuseColor.rgb = mix(diffuseColor.rgb, diffuse * min(vec3(1.), vec3(dot(sampledDiffuseColor.rgb, vec3(.3, .59, .11)) * 2.6)), dicat);
#endif`);
    };
    atap.customProgramCacheKey = () => 'genteng-dicat';
    // Kaca dari luar tampak gelap dan memantulkan langit
    const kaca = new THREE.MeshStandardMaterial({ color: '#2d4552', roughness: .08, metalness: .5, transparent: true, opacity: .88 });
    const hasil = {
        dinding, dindingBawah, aksen, atap, bubungan, kaca,
        atur({ warna = '#2563eb', warna_dinding, warna_atap } = {}) {
            const d = new THREE.Color(warna_dinding || WARNA_DINDING);
            dinding.color.copy(d);
            dindingBawah.color.copy(d).multiplyScalar(.74);
            aksen.color.set(warna);
            dicat.value = warna_atap ? 1 : 0;
            atap.color.set(warna_atap || '#ffffff');
            bubungan.color.set(warna_atap || '#8f4c33').multiplyScalar(warna_atap ? .7 : 1);
            return hasil;
        },
    };
    return hasil.atur(g);
}

const simpananBahan = new Map();
/** Bahan bersama untuk gedung dengan warna yang sama (di peta). */
const bahanBersama = g => {
    const k = [g.warna, g.warna_dinding, g.warna_atap].join();
    if (!simpananBahan.has(k)) simpananBahan.set(k, bahanGedung(g));
    return simpananBahan.get(k);
};

/* ---------- Bentuk 3D ---------- */

function bentuk(luar, lubang = []) {
    const v = r => r.map(p => new THREE.Vector2(...p)), s = new THREE.Shape(v(luar));
    s.holes = lubang.map(h => new THREE.Path(v(h)));
    return s;
}

/** Pelat datar setebal t dengan permukaan atas (hampir) di y = 0. UV dalam meter. */
const pelat = (bahan, t, luar, lubang) => new THREE.Mesh(new THREE.ExtrudeGeometry(bentuk(luar, lubang), { depth: t, bevelEnabled: false }).rotateX(Math.PI / 2).translate(0, -.012, 0), bahan);

function datar(r, skala) {
    const g = new THREE.ShapeGeometry(bentuk(r)).rotateX(Math.PI / 2), { uv, normal } = g.attributes;
    for (let i = 0; i < uv.count; i++) { uv.setXY(i, uv.getX(i) / skala, uv.getY(i) / skala); normal.setXYZ(i, 0, 1, 0); }
    const ix = g.index.array;
    for (let i = 0; i < ix.length; i += 3) [ix[i], ix[i + 1]] = [ix[i + 1], ix[i]]; // hadapkan ke atas
    return g;
}

function ubin(r) {
    const m = new THREE.Mesh(datar(r, 1.6), BAHAN.lantai);
    m.receiveShadow = true;
    return m;
}

/** Letakkan objek yang memanjang di sumbu x pada garis a–b. */
function pada(o, a, b, y = 0) {
    const [x, z] = tengah(a, b);
    const g = grup(o);
    g.position.set(x, y, z);
    g.rotation.y = Math.atan2(a[1] - b[1], b[0] - a[0]);
    return g;
}

/** Geser lingkaran ke luar sejauh d. */
function lebarkan(r, d) {
    const n = sisi(r).map(([a, b]) => { const s = satuan(kurang(b, a)); return [s[1], -s[0]]; });
    return r.map((p, i) => {
        const a = n.at(i - 1), b = n[i], k = d / Math.max(.35, 1 + titikKali(a, b));
        return [p[0] + (a[0] + b[0]) * k, p[1] + (a[1] + b[1]) * k];
    });
}

function buatAtap(luar, lubang, y, bahan) {
    const cincin = [luar, ...lubang], semuaSisi = cincin.flatMap(sisi), hasil = new THREE.Group(), kerangka = new THREE.Group();
    hasil.add(pelat(BAHAN.beton, .12, luar, lubang));
    let muka = null;
    try {
        muka = Kerangka.SkeletonBuilder.BuildFromGeoJSON([cincin]).Edges.map(e => e.Polygon.map(v => [v.X, v.Y]));
        const total = muka.reduce((n, m) => n + Math.abs(luas(m)), 0), asli = luas(luar) + lubang.reduce((n, h) => n + luas(h), 0);
        if (Math.abs(total - asli) > asli * .02) muka = null;
    } catch { /* denah terlalu rumit: pakai atap datar */ }

    if (!muka) {
        const tepi = new THREE.Group();
        semuaSisi.forEach(([a, b]) => tepi.add(pada(kotak(bahan.dinding, panjang(kurang(b, a)) + .2, .9, .2), a, b)));
        hasil.add(jadikanMesh(tepi));
        hasil.position.y = y;
        return hasil;
    }

    const { atap: genteng, bubungan } = bahan;
    const dekat = (p, q) => panjang(kurang(p, q)) < .02, pos = [], uv = [], garis = new Map();
    const alas = muka.map(m => semuaSisi.find(([a, b]) => m.some(p => dekat(p, a)) && m.some(p => dekat(p, b))));
    const tinggiMaks = Math.max(...muka.flatMap((m, i) => alas[i] ? m.map(p => silang(satuan(kurang(alas[i][1], alas[i][0])), kurang(p, alas[i][0]))) : [0]));
    const miring = Math.min(.55, 4.5 / tinggiMaks), kemiringan = Math.hypot(1, miring);
    const cekung = cincin.flatMap(r => r.filter((p, i) => silang(satuan(kurang(p, r.at(i - 1))), satuan(kurang(r[(i + 1) % r.length], p))) < -.05));

    const tulis = (titik, segitiga, [a, b]) => {
        const u = satuan(kurang(b, a)), t = titik.map(p => { const d = kurang(p, a); return { p, h: silang(u, d), s: titikKali(u, d) }; });
        segitiga.forEach(s => {
            if (silang(kurang(titik[s[1]], titik[s[0]]), kurang(titik[s[2]], titik[s[0]])) > 0) s = [s[0], s[2], s[1]];
            s.forEach(k => { pos.push(t[k].p[0], t[k].h * miring, t[k].p[1]); uv.push(t[k].s, t[k].h * kemiringan); });
        });
        return t;
    };
    muka.forEach((m, i) => {
        if (!alas[i]) return;
        const titik = m.filter((p, k) => !dekat(p, m.at(k - 1)));
        if (titik.length < 3) return;
        const t = tulis(titik, THREE.ShapeUtils.triangulateShape(titik.map(p => new THREE.Vector2(...p)), []), alas[i]);
        sisi(t).forEach(([a, b]) => {
            if (a.h < .02 && b.h < .02 || [a, b].some(q => q.h < .02 && cekung.some(c => dekat(c, q.p)))) return;
            const v = q => new THREE.Vector3(q.p[0], q.h * miring + .02, q.p[1]);
            garis.set([a, b].map(q => q.p.map(n => n.toFixed(1)).join()).sort().join('|'), [v(a), v(b)]);
        });
    });
    // Teritis: atap diteruskan melewati dinding
    cincin.forEach(r => {
        const l = lebarkan(r, TERITIS);
        r.forEach((a, i) => {
            const j = (i + 1) % r.length;
            tulis([a, r[j], l[j], l[i]], [[0, 1, 2], [0, 2, 3]], [a, r[j]]);
            kerangka.add(pada(kotak(BAHAN.kusen, panjang(kurang(l[j], l[i])) + .04, .2, .04), l[i], l[j], -TERITIS * miring - .16));
        });
    });
    garis.forEach(([a, b]) => {
        const p = a.distanceTo(b);
        if (p < .05) return;
        const m = new THREE.Mesh(new THREE.CylinderGeometry(.11, .11, p, 10), bubungan);
        m.position.copy(a).lerp(b, .5);
        m.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), b.clone().sub(a).normalize());
        kerangka.add(m);
    });
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
    g.computeVertexNormals();
    const m = new THREE.Mesh(g, genteng);
    m.castShadow = m.receiveShadow = true;
    hasil.add(m, jadikanMesh(kerangka));
    hasil.position.y = y;
    return hasil;
}

function buatTangga(g, sayap, r, b1) {
    const { u, v, putar } = sayap, s = r.map(p => titikKali(p, u)), a = (Math.min(...s) + Math.max(...s)) / 2;
    const t = new THREE.Group(), h = TL / 18, langkah = .28, jauh = langkah * 9;
    for (let k = 0; k < 9; k++) {
        t.add(kotak(BAHAN.beton, 1.3, h + .1, langkah + .03, .7, k * h - .1, -.2 - langkah * (k + .5)));
        t.add(kotak(BAHAN.beton, 1.3, h + .1, langkah + .03, -.7, (k + 9) * h - .1, -.2 - jauh + langkah * (k + .5)));
    }
    t.add(kotak(BAHAN.beton, 2.75, .16, 1.2, 0, 9 * h - .16, -.8 - jauh));
    t.position.set(u[0] * a + v[0] * b1, 0, u[1] * a + v[1] * b1);
    t.rotation.y = putar;
    g.add(t);
}

/**
 * Bangun satu gedung. denah: meter; lantai: [[ruangan, ...], ...] per lantai; bahan: dari bahanGedung().
 * jauh: hanya dilihat dari luar, jadi sekat, tangga, dan jeruji pagar yang rapat dilewati.
 * ubah: ubahan tembok {"lantai|x,z": {h: true} | {o: [{t, j}]}}; bila diberikan, hasilnya juga memuat daftar tembok untuk diedit.
 * Hasil: {lantai: [Group], atap: Group, kamar: [{ruangan, lantai, ubin, pusat, putar, p, l}], luar, lubang, rabat, depan, tembok}
 */
export function buatGedung(denah, lantai, bahan, jauh = false, ubah = null) {
    const { aksen } = bahan, bahanDinding = { dinding: bahan.dinding, dindingBawah: bahan.dindingBawah, kaca: bahan.kaca };
    const bagian = pisahLubang(denah);
    const luar = searah(bersihkan(bagian.luar), true), lubang = bagian.lubang.map(h => searah(bersihkan(h), false)), cincin = [luar, ...lubang];
    const xs = luar.map(p => p[0]), zs = luar.map(p => p[1]), pusat = [(Math.min(...xs) + Math.max(...xs)) / 2, (Math.min(...zs) + Math.max(...zs)) / 2];
    const potongan = belah(sambung(luar, lubang));
    // Koridor menghadap halaman dalam (denah L/U/berlubang) atau ke depan (denah persegi)
    const hadap = potongan.length > 1 ? pusat : [pusat[0], pusat[1] + 1e3];
    const sayap = potongan.map(r => ukurSayap(r, cincin, hadap)).sort((a, b) => luas(b.r) - luas(a.r));
    const bertingkat = lantai.length > 1, utama = sayap[0];
    if (!sayap.some(s => s.layak)) utama.layak = true;
    utama.tangga = bertingkat && utama.koridor && utama.a1 - utama.a0 >= 8 && utama.b1 - utama.b0 >= 6.4 ? TANGGA : 0;

    const kamar = [], tembok = [], bidangDenah = [];
    const grupLantai = lantai.map((isi, i) => {
        const g = new THREE.Group(), b = new THREE.Group(), ada = new Set(), antre = [...isi];
        g.position.y = i * TL;
        if (!i) b.add(pelat(BAHAN.beton, .45, lebarkan(luar, .12), lubang.map(h => lebarkan(h, .12))));
        cincin.flatMap(sisi).forEach(([p, q]) => b.add(pada(kotak(aksen, panjang(kurang(q, p)) + .2, i < lantai.length - 1 ? .26 : .12, .2), p, q, TINGGI - .01)));

        const dinding = (p, q, bukaan) => {
            const kunci = tengah(p, q).map(n => n.toFixed(1)).join(), n = panjang(kurang(q, p));
            if (n < .15 || ada.has(kunci)) return;
            ada.add(kunci);
            // t: jarak tengah bukaan dari titik p sepanjang tembok
            const asli = bukaan ? bukaanDinding(n, bukaan === 'pintu').map(o => ({ t: n / 2 - o.x, j: o.pintu ? 'pintu' : 'jendela' })) : [];
            const id = `${i}|${kunci}`, u = ubah?.[id], hapus = u?.h === true, isiBukaan = u?.o ?? asli;
            if (ubah) tembok.push({ lantai: i, kunci: id, a: p, b: q, panjang: n, bukaan: isiBukaan, asli, hapus });
            if (!hapus) b.add(pada(buatDinding(n + .13, isiBukaan.map(o => ({ x: o.t - n / 2, pintu: o.j === 'pintu' })), true, bahanDinding), p, q));
        };

        // Bagi setiap sayap menjadi deretan ruangan; tambah sekat bila ruangan tercatat lebih banyak
        const layak = sayap.filter(s => s.layak), ruang = s => s.a1 - s.a0 - (s.tangga ?? 0);
        layak.forEach(s => { s.n = Math.max(1, Math.round(ruang(s) / 8.5)); });
        while (layak.length && layak.reduce((n, s) => n + s.n, 0) < isi.length) layak.reduce((x, s) => ruang(s) / s.n > ruang(x) / x.n ? s : x).n++;

        sayap.forEach(s => {
            const { u, v, a0, a1, b1, koridor } = s, batas = b1 - koridor;
            const petak = [];
            let x = a0;
            if (s.tangga) petak.push([x, x += s.tangga, null, true]);
            const milik = Array.from({ length: s.layak ? s.n : 1 }, () => s.layak ? antre.shift() ?? null : null);
            const bobot = milik.map(r => r?.tata.panjang ?? 8.5), total = bobot.reduce((p, q) => p + q, 0), sisaRuang = a1 - x;
            milik.forEach((r, k) => petak.push([x, x += sisaRuang * bobot[k] / total, r, false]));

            petak.forEach(([dari, sampai, r, tangga]) => {
                let bidang = potong(potong(potong(s.r, v, batas), u, sampai), [-u[0], -u[1]], -dari);
                if (bidang.length < 3) {
                    if (!r) return; // ruangan yang tercatat harus tetap tampil
                    bidang = [[sampai, s.b0], [sampai, batas], [dari, batas], [dari, s.b0]].map(([a, b]) => [u[0] * a + v[0] * b, u[1] * a + v[1] * b]);
                }
                if (ubah) bidangDenah.push({ lantai: i, titik: bidang, j: tangga ? 'tangga' : 'ruang', r: r?.id ?? null });
                if (!tangga || !i) {
                    const lt = ubin(bidang);
                    lt.position.y = .004;
                    g.add(lt);
                    if (i) b.add(pelat(BAHAN.beton, .24, bidang));
                    if (r) {
                        const [p, l] = [sampai - dari, batas - s.b0], t = [(dari + sampai) / 2, (s.b0 + batas) / 2];
                        lt.userData.ruangan = r;
                        kamar.push({ ruangan: r, lantai: i, ubin: lt, u, v, putar: s.putar, p: p - .2, l: l - .2, pusat: new THREE.Vector3(u[0] * t[0] + v[0] * t[1], i * TL, u[1] * t[0] + v[1] * t[1]) });
                    }
                }
                if (tangga && !jauh && i < lantai.length - 1) buatTangga(b, s, bidang, batas);
                sisi(bidang).forEach(([p, q]) => {
                    const d = satuan(kurang(q, p)), n = [d[1], -d[0]], m = tengah(p, q), depan = titikKali(n, v) > .9 && Math.abs(titikKali(m, v) - batas) < .15;
                    if (depan && koridor) { if (!tangga) dinding(p, q, 'pintu'); return; }
                    if (!diTepi(m, cincin)) return jauh || dinding(p, q);
                    dinding(p, q, depan && !i && s.layak ? 'pintu' : Math.abs(titikKali(n, v)) > .5 || potongan.length > 1 ? 'jendela' : null);
                });
            });

            if (!koridor) return;
            const jalur = potong(s.r, [-v[0], -v[1]], -batas);
            if (jalur.length < 3) return;
            if (ubah) bidangDenah.push({ lantai: i, titik: jalur, j: 'selasar', r: null });
            const lt = ubin(jalur);
            lt.position.y = .003;
            g.add(lt);
            if (i) b.add(pelat(BAHAN.beton, .24, jalur));
            sisi(jalur).forEach(([p, q]) => {
                const m = tengah(p, q), n = panjang(kurang(q, p));
                if (!diTepi(m, cincin) || n < .3) return;
                const d = satuan(kurang(q, p)), tiang = Math.max(1, Math.round(n / 4));
                for (let k = 0; k <= tiang; k++) {
                    const [tx, tz] = [p[0] + d[0] * n * k / tiang, p[1] + d[1] * n * k / tiang], kunci = `t${tx.toFixed(1)},${tz.toFixed(1)}`;
                    if (ada.has(kunci)) continue;
                    ada.add(kunci);
                    b.add(pada(grup(kotak(bahan.dinding, .26, TINGGI, .26), kotak(aksen, .3, .5, .3)), [tx - d[0], tz - d[1]], [tx + d[0], tz + d[1]]));
                }
                if (!i) return;
                const pagar = grup(kotak(BAHAN.kusen, n, .06, .08, 0, 1), kotak(BAHAN.kusen, n, .04, .05, 0, .12));
                for (let x = -n / 2 + .2; x < n / 2; x += jauh ? .8 : .2) pagar.add(kotak(BAHAN.kusen, .025, .9, .025, x, .12));
                b.add(pada(pagar, p, q));
            });
        });
        g.add(jadikanMesh(b));
        return g;
    });
    // Sisi depan: arah yang terbuka dilihat dari muka sayap utama, mis. mulut huruf U
    const { u, v, a0, a1, b1 } = utama, muka = [0, 1].map(k => u[k] * (a0 + a1) / 2 + v[k] * (b1 + 3));
    const depan = [v, u, [-u[0], -u[1]]].find(d => [0, 4, 8, 12, 16, 20, 25, 30, 40].every(n => !diDalam([muka[0] + d[0] * n, muka[1] + d[1] * n], cincin))) ?? v;
    return { lantai: grupLantai, atap: buatAtap(luar, lubang, lantai.length * TL, bahan), kamar, luar, lubang, rabat: datar(lebarkan(luar, 1.3), 1), depan, tembok, bidang: bidangDenah, sumbu: utama.u };
}

/* ---------- Gedung dari denah gambar sendiri ---------- */

const PETAK = .5; // denah digambar pada kisi 0,5 m

/** Garis tepi gabungan petak terisi. Lingkaran luar searah positif, halaman tengah (lubang) berlawanan. */
function garisTepi(petak) {
    const keluar = new Map(), tambah = (a, b) => { const k = a.join(); if (!keluar.has(k)) keluar.set(k, []); keluar.get(k).push(b); };
    petak.forEach(k => {
        const [i, j] = k.split(',').map(Number), [x0, z0, x1, z1] = [i * PETAK, j * PETAK, (i + 1) * PETAK, (j + 1) * PETAK];
        if (!petak.has(`${i},${j - 1}`)) tambah([x0, z0], [x1, z0]);
        if (!petak.has(`${i + 1},${j}`)) tambah([x1, z0], [x1, z1]);
        if (!petak.has(`${i},${j + 1}`)) tambah([x1, z1], [x0, z1]);
        if (!petak.has(`${i - 1},${j}`)) tambah([x0, z1], [x0, z0]);
    });
    const hasil = [];
    while (keluar.size) {
        const k0 = keluar.keys().next().value;
        let a = k0.split(',').map(Number), k = k0, arah = null;
        const lingkar = [a];
        for (let n = 0; n < 1e5; n++) {
            const pilihan = keluar.get(k);
            // Pada titik yang hanya bersinggungan sudut, belok kiri supaya tiap bagian jadi lingkaran sendiri
            let i = 0;
            if (arah && pilihan.length > 1) pilihan.forEach((b, m) => { if (silang(arah, kurang(b, a)) > silang(arah, kurang(pilihan[i], a))) i = m; });
            const b = pilihan.splice(i, 1)[0];
            if (!pilihan.length) keluar.delete(k);
            arah = kurang(b, a);
            a = b;
            k = b.join();
            if (k === k0) break;
            lingkar.push(b);
        }
        const r = bersihkan(lingkar, .05);
        if (r.length >= 3) hasil.push(r);
    }
    const luarnya = hasil.filter(r => luas(r) > 0);
    return luarnya.map(luar => ({ luar, lubang: hasil.filter(h => luas(h) < 0 && diDalam(h[0].map((n, m) => n + (m ? .01 : .01)), [luar])) }));
}

const persegi = ({ x, z, p, l }) => [[x, z], [x + p, z], [x + p, z + l], [x, z + l]];

const petakRuang = daftar => {
    const s = new Set();
    daftar.forEach(({ x, z, p, l }) => {
        for (let i = Math.round(x / PETAK); i < Math.round((x + p) / PETAK); i++) for (let j = Math.round(z / PETAK); j < Math.round((z + l) / PETAK); j++) s.add(`${i},${j}`);
    });
    return s;
};

/** Bagian garis a–b (sejajar sumbu) yang tidak tertutup tembok. */
function bagianTerbuka(a, b, dinding) {
    const sx = Math.abs(a[1] - b[1]) < 1e-6, s0 = Math.min(sx ? a[0] : a[1], sx ? b[0] : b[1]), s1 = Math.max(sx ? a[0] : a[1], sx ? b[0] : b[1]), tetap = sx ? a[1] : a[0];
    const tutup = dinding.filter(d => sx ? Math.abs(d.a[1] - tetap) < .01 && Math.abs(d.b[1] - tetap) < .01 : Math.abs(d.a[0] - tetap) < .01 && Math.abs(d.b[0] - tetap) < .01)
        .map(d => sx ? [Math.min(d.a[0], d.b[0]), Math.max(d.a[0], d.b[0])] : [Math.min(d.a[1], d.b[1]), Math.max(d.a[1], d.b[1])]).sort((p, q) => p[0] - q[0]);
    const hasil = [];
    let s = s0;
    tutup.forEach(([p, q]) => { if (p > s + .05) hasil.push([s, Math.min(p, s1)]); s = Math.max(s, q); });
    if (s1 > s + .05) hasil.push([s, s1]);
    return hasil.filter(([p, q]) => q > p + .05).map(([p, q]) => sx ? [[p, tetap], [q, tetap]] : [[tetap, p], [tetap, q]]);
}

/** Persegi r dikurangi persegi-persegi buang (mis. lubang tangga), dipecah menjadi persegi pada kisi. */
function sisaPersegi(r, buang) {
    const kena = buang.filter(t => t.x < r.x + r.p - 1e-6 && t.x + t.p > r.x + 1e-6 && t.z < r.z + r.l - 1e-6 && t.z + t.l > r.z + 1e-6);
    if (!kena.length) return [r];
    const sisa = petakRuang([r]);
    petakRuang(kena).forEach(k => sisa.delete(k));
    const hasil = [], ada = (i, j) => sisa.has(`${i},${j}`);
    [...sisa].map(k => k.split(',').map(Number)).sort((a, b) => a[1] - b[1] || a[0] - b[0]).forEach(([i, j]) => {
        if (!ada(i, j)) return;
        let w = 1, h = 1;
        while (ada(i + w, j)) w++;
        while (Array.from({ length: w }, (_, d) => ada(i + d, j + h)).every(Boolean)) h++;
        for (let d = 0; d < w; d++) for (let e = 0; e < h; e++) sisa.delete(`${i + d},${j + e}`);
        hasil.push({ x: i * PETAK, z: j * PETAK, p: w * PETAK, l: h * PETAK });
    });
    return hasil;
}

/**
 * Ubah gedung otomatis (hasil buatGedung dengan ubah) menjadi denah sejajar kisi yang bisa diedit penuh.
 * sudut: putaran denah terhadap peta; titik denah = titik peta (meter) diputar sebesar sudut seperti rotation.y.
 */
export function jadikanDenah(b) {
    const sudut = Math.atan2(b.sumbu[1], b.sumbu[0]), c = Math.cos(sudut), s = Math.sin(sudut);
    const putar = ([x, z]) => [x * c + z * s, -x * s + z * c], kisi = n => Math.round(n / PETAK) * PETAK;
    const lantai = b.lantai.map(() => ({ ruang: [], dinding: [] })), ada = new Set();
    b.bidang.forEach(({ lantai: i, titik, j, r }) => {
        const t = titik.map(putar), xs = t.map(p => p[0]), zs = t.map(p => p[1]);
        const x = kisi(Math.min(...xs)), z = kisi(Math.min(...zs)), p = kisi(Math.max(...xs)) - x, l = kisi(Math.max(...zs)) - z;
        if (p >= PETAK && l >= PETAK) lantai[i].ruang.push({ x, z, p, l, j, ...(r != null ? { r } : {}) });
    });
    b.tembok.forEach(({ lantai: i, a, b: q, panjang: n, bukaan, hapus }) => {
        if (hapus) return;
        let [p1, p2] = [a, q].map(putar);
        // Tembok diluruskan mengikuti sumbu yang paling dekat
        if (Math.abs(p2[0] - p1[0]) >= Math.abs(p2[1] - p1[1])) { const z = kisi((p1[1] + p2[1]) / 2); p1 = [kisi(p1[0]), z]; p2 = [kisi(p2[0]), z]; }
        else { const x = kisi((p1[0] + p2[0]) / 2); p1 = [x, kisi(p1[1])]; p2 = [x, kisi(p2[1])]; }
        const m = Math.hypot(p2[0] - p1[0], p2[1] - p1[1]), kunci = `${i}|${[p1.join(), p2.join()].sort().join('|')}`;
        if (m < PETAK || ada.has(kunci)) return;
        ada.add(kunci);
        const o = bukaan.map(x => ({ t: +Math.max(.6, Math.min(m - .6, x.t * m / n)).toFixed(3), j: x.j }));
        lantai[i].dinding.push({ a: p1, b: p2, ...(o.length ? { o } : {}) });
    });
    return { sudut, lantai };
}

function buatTanggaLurus(r, tinggi) {
    const panjangX = r.p >= r.l, n = 18, jalan = Math.min(panjangX ? r.p : r.l, 5.6) - .3, lebar = Math.min(1.6, (panjangX ? r.l : r.p) - .2), t = new THREE.Group();
    for (let k = 0; k < n; k++) t.add(kotak(BAHAN.beton, jalan / n + .02, tinggi * (k + 1) / n, lebar, -jalan / 2 + jalan * (k + .5) / n, 0));
    t.add(kotak(BAHAN.logam, jalan, .04, .04, 0, tinggi / 2 + .9, lebar / 2));
    t.position.set(r.x + r.p / 2, 0, r.z + r.l / 2);
    t.rotation.y = panjangX ? 0 : -Math.PI / 2;
    return t;
}

/**
 * Bangun gedung dari denah gambar sendiri: {lantai: [{ruang, dinding}]} (lihat migrasi tata_denah).
 * ruangan: Map id → data ruangan. Hasilnya sama dengan buatGedung, ditambah nama: label bagian lain (toilet, gudang, lobi, ...).
 */
export function buatGedungDenah(rencana, ruangan, bahan, geser = null) {
    const { aksen } = bahan, bahanDinding = { dinding: bahan.dinding, dindingBawah: bahan.dindingBawah, kaca: bahan.kaca };
    // Geser supaya titik tengah denah di 0,0 (tetap di kisi)
    const semua = rencana.lantai.flatMap(l => l.ruang), xs = semua.flatMap(r => [r.x, r.x + r.p]), zs = semua.flatMap(r => [r.z, r.z + r.l]);
    const [gx, gz] = geser ?? (semua.length ? [xs, zs].map(n => Math.round((Math.min(...n) + Math.max(...n)) / 2 / PETAK) * PETAK) : [0, 0]);
    const lantai = rencana.lantai.map(l => ({
        ruang: l.ruang.map(r => ({ ...r, x: r.x - gx, z: r.z - gz })),
        dinding: l.dinding.map(d => ({ ...d, a: [d.a[0] - gx, d.a[1] - gz], b: [d.b[0] - gx, d.b[1] - gz] })),
    }));
    const rumput = bahanFoto('leafy_grass', 3, { color: '#b5d48c' });
    const kamar = [], nama = [], terpakai = new Set(), tembok = [];
    let atap = new THREE.Group(), utama = null;

    const grupLantai = lantai.map(({ ruang, dinding }, i) => {
        const g = new THREE.Group(), b = new THREE.Group(), ada = new Set();
        g.position.y = i * TL;
        const tanggaBawah = i ? lantai[i - 1].ruang.filter(r => r.j === 'tangga') : [];
        const beratap = ruang.filter(r => r.j !== 'taman'), tepi = garisTepi(petakRuang(beratap));
        if (!i) utama = tepi.sort((p, q) => luas(q.luar) - luas(p.luar))[0] ?? null;

        ruang.forEach(r => {
            const titik = persegi(r);
            if (r.j === 'taman') {
                if (i) return; // di lantai atas taman menjadi ruang terbuka
                const m = new THREE.Mesh(datar(titik, 1), rumput);
                m.position.y = -.12;
                m.receiveShadow = true;
                g.add(m);
                return;
            }
            // Lantai di atas tangga lantai bawah dibiarkan berlubang untuk tangga
            const sisa = i ? sisaPersegi(r, tanggaBawah) : [r];
            if (sisa.length) {
                const lt = new THREE.Group();
                sisa.forEach(q => {
                    const t = persegi(q), m = ubin(t);
                    m.position.y = .004;
                    lt.add(m);
                    b.add(pelat(BAHAN.beton, i ? .24 : .45, i ? t : lebarkan(t, .06)));
                });
                g.add(lt);
                const data = r.r != null && !terpakai.has(r.r) ? ruangan.get(r.r) : null;
                const pusat = new THREE.Vector3(r.x + r.p / 2, i * TL, r.z + r.l / 2);
                if (data) {
                    terpakai.add(r.r);
                    lt.traverse(m => { m.userData.ruangan = data; });
                    const tegak = r.l > r.p; // susunan ruangan memanjang di sumbu x-nya sendiri
                    kamar.push({ ruangan: data, lantai: i, ubin: lt, putar: tegak ? Math.PI / 2 : 0, p: (tegak ? r.l : r.p) - .2, l: (tegak ? r.p : r.l) - .2, pusat });
                } else if (r.n && !['selasar'].includes(r.j)) nama.push({ nama: r.n, lantai: i, pusat });
            }
            if (r.j === 'tangga' && i < lantai.length - 1) b.add(buatTanggaLurus(r, TL));
        });

        dinding.forEach((d, k) => {
            const n = panjang(kurang(d.b, d.a));
            if (n < .1) return;
            tembok.push({ lantai: i, a: d.a, b: d.b, panjang: n, bukaan: d.o ?? [], sumber: rencana.lantai[i].dinding[k] });
            const bukaan = (d.o ?? []).map(o => ({ x: o.t - n / 2, pintu: o.j === 'pintu' }));
            b.add(pada(buatDinding(n + .13, bukaan, true, bahanDinding), d.a, d.b));
        });

        // Tepi bangunan: balok lis di atas, tiang dan pagar (lantai atas) di bagian yang tidak bertembok, mis. selasar
        tepi.flatMap(({ luar, lubang }) => [luar, ...lubang]).flatMap(sisi).forEach(([p, q]) => {
            b.add(pada(kotak(aksen, panjang(kurang(q, p)) + .2, i < lantai.length - 1 ? .26 : .12, .2), p, q, TINGGI - .01));
            bagianTerbuka(p, q, dinding).forEach(([s, e]) => {
                const n = panjang(kurang(e, s)), d = satuan(kurang(e, s)), jumlah = Math.max(1, Math.round(n / 3.5));
                for (let k = 0; k <= jumlah; k++) {
                    const [tx, tz] = [s[0] + d[0] * n * k / jumlah, s[1] + d[1] * n * k / jumlah], kunci = `${tx.toFixed(1)},${tz.toFixed(1)}`;
                    if (ada.has(kunci)) continue;
                    ada.add(kunci);
                    b.add(pada(grup(kotak(bahan.dinding, .26, TINGGI, .26), kotak(aksen, .3, .5, .3)), [tx - d[0], tz - d[1]], [tx + d[0], tz + d[1]]));
                }
                if (!i || n < .3) return;
                const pagar = grup(kotak(BAHAN.kusen, n, .06, .08, 0, 1), kotak(BAHAN.kusen, n, .04, .05, 0, .12));
                for (let x = -n / 2 + .2; x < n / 2; x += .2) pagar.add(kotak(BAHAN.kusen, .025, .9, .025, x, .12));
                b.add(pada(pagar, s, e));
            });
        });

        // Atap: genteng di lantai teratas, dak beton di bagian lantai bawah yang tidak tertutup lantai di atasnya
        if (i === lantai.length - 1) tepi.forEach(({ luar, lubang }) => atap.add(buatAtap(luar, lubang, lantai.length * TL, bahan)));
        else {
            const atas = petakRuang(lantai[i + 1].ruang.filter(r => r.j !== 'taman')), sendiri = petakRuang(beratap);
            const terbuka = new Set([...sendiri].filter(k => !atas.has(k)));
            garisTepi(terbuka).forEach(({ luar, lubang }) => {
                const dak = pelat(BAHAN.beton, .15, luar, lubang);
                dak.position.y = TL - .02;
                b.add(dak);
            });
        }
        g.add(jadikanMesh(b));
        return g;
    });

    const luar = utama?.luar ?? [[-5, -5], [5, -5], [5, 5], [-5, 5]];
    return { lantai: grupLantai, atap, kamar, nama, luar, lubang: utama?.lubang ?? [], rabat: datar(lebarkan(luar, 1.3), 1), depan: [0, 1], tembok, geser: [gx, gz] };
}

/* ---------- Gedung di atas peta ---------- */

/** Lapisan MapLibre berisi gedung 3D. atur(daftar) menerima [{id, denah, jumlah_lantai, warna, warna_dinding, warna_atap}]. */
export function lapisanPeta(map) {
    const scene = new THREE.Scene(), camera = new THREE.Camera(), ada = new Map();
    const matahari = new THREE.DirectionalLight('#fff0d6', 2.4);
    matahari.position.set(-.6, 1, .7);
    scene.add(new THREE.HemisphereLight('#ffffff', '#b9b2a2', 2), matahari);
    let renderer, urutan = 0;
    THREE.DefaultLoadingManager.onLoad = () => map.triggerRepaint();
    map.addLayer({
        id: 'gedung-nyata', type: 'custom', renderingMode: '3d',
        onAdd(_, gl) {
            renderer = new THREE.WebGLRenderer({ canvas: map.getCanvas(), context: gl });
            renderer.autoClear = false;
        },
        render(_, { defaultProjectionData }) {
            // Tiap gedung digambar dari titiknya sendiri supaya posisinya tepat walau berjauhan
            ada.forEach(({ model, matriks }) => {
                ada.forEach(a => { a.model.visible = a.model === model; });
                camera.projectionMatrix.fromArray(defaultProjectionData.mainMatrix).multiply(matriks);
                camera.projectionMatrixInverse.copy(camera.projectionMatrix).invert();
                renderer.resetState();
                renderer.render(scene, camera);
            });
        },
    });
    return {
        async atur(daftar) {
            const nomor = ++urutan, kunci = g => JSON.stringify([g.id, g.denah, g.jumlah_lantai, g.warna, g.warna_dinding, g.warna_atap]), pakai = new Set(daftar.map(kunci));
            ada.forEach(({ model }, k) => {
                if (pakai.has(k)) return;
                model.traverse(o => o.geometry?.dispose());
                scene.remove(model);
                ada.delete(k);
            });
            map.triggerRepaint();
            for (const g of daftar) {
                if (ada.has(kunci(g))) continue;
                await new Promise(r => setTimeout(r)); // bertahap agar peta tidak macet
                if (nomor !== urutan) return;
                const asal = g.denah[0], b = buatGedung(keMeter(g.denah, asal), Array.from({ length: g.jumlah_lantai }, () => []), bahanBersama(g), true);
                const model = new THREE.Group().add(...b.lantai, b.atap), m = maplibregl.MercatorCoordinate.fromLngLat(asal), s = m.meterInMercatorCoordinateUnits();
                const matriks = new THREE.Matrix4().makeTranslation(m.x, m.y, 0).scale(new THREE.Vector3(s, -s, s)).multiply(new THREE.Matrix4().makeRotationX(Math.PI / 2));
                scene.add(model);
                ada.set(kunci(g), { model, matriks });
                map.triggerRepaint();
            }
        },
    };
}
