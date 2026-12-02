--
-- PostgreSQL database dump
--

\restrict DEH8BnsfHI45Ad3JbKepEt6jmSmOwE3QXd2Z8iIXBywFzSJLLcpl3aPCKpYiv50

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-12-01 15:21:34

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 228 (class 1259 OID 24993)
-- Name: atribut; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.atribut (
    produkid integer NOT NULL,
    tipe character varying(100)
);


ALTER TABLE public.atribut OWNER TO postgres;

--
-- TOC entry 231 (class 1259 OID 25025)
-- Name: detail_po; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.detail_po (
    poid integer NOT NULL,
    produkid integer NOT NULL,
    harga_satuan numeric(15,2) NOT NULL,
    jumlah_produk integer NOT NULL,
    CONSTRAINT chk_detail_po_harga CHECK ((harga_satuan >= (0)::numeric)),
    CONSTRAINT chk_detail_po_jumlah CHECK ((jumlah_produk > 0))
);


ALTER TABLE public.detail_po OWNER TO postgres;

--
-- TOC entry 234 (class 1259 OID 25067)
-- Name: detail_surat_jalan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.detail_surat_jalan (
    suratjalanid integer NOT NULL,
    produkid integer NOT NULL,
    jumlah_kirim integer NOT NULL,
    CONSTRAINT chk_jumlah_kirim CHECK ((jumlah_kirim > 0))
);


ALTER TABLE public.detail_surat_jalan OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 24980)
-- Name: device; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.device (
    produkid integer NOT NULL,
    jenis_garansi character varying(50) DEFAULT 'Resmi 1 Tahun'::character varying,
    ram_storage character varying(50)
);


ALTER TABLE public.device OWNER TO postgres;

--
-- TOC entry 238 (class 1259 OID 25110)
-- Name: informasi_transfer; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.informasi_transfer (
    int_id integer NOT NULL,
    tanggal_int date NOT NULL,
    jenis_int character varying(50) NOT NULL,
    dokumen_int text,
    karyawanid integer
);


ALTER TABLE public.informasi_transfer OWNER TO postgres;

--
-- TOC entry 237 (class 1259 OID 25109)
-- Name: informasi_transfer_int_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.informasi_transfer_int_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.informasi_transfer_int_id_seq OWNER TO postgres;

--
-- TOC entry 5165 (class 0 OID 0)
-- Dependencies: 237
-- Name: informasi_transfer_int_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.informasi_transfer_int_id_seq OWNED BY public.informasi_transfer.int_id;


--
-- TOC entry 220 (class 1259 OID 24918)
-- Name: karyawan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.karyawan (
    karyawanid integer NOT NULL,
    nama_karyawan character varying(100) NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL,
    no_hp character varying(20),
    jabatan character varying(50),
    atasanid integer
);


ALTER TABLE public.karyawan OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 24917)
-- Name: karyawan_karyawanid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.karyawan_karyawanid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.karyawan_karyawanid_seq OWNER TO postgres;

--
-- TOC entry 5166 (class 0 OID 0)
-- Dependencies: 219
-- Name: karyawan_karyawanid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.karyawan_karyawanid_seq OWNED BY public.karyawan.karyawanid;


--
-- TOC entry 226 (class 1259 OID 24961)
-- Name: produk; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.produk (
    produkid integer NOT NULL,
    display_name character varying(150) NOT NULL,
    model character varying(100),
    kategori character varying(50),
    harga_jual numeric(15,2) NOT NULL,
    poset_produk text,
    jumlah integer DEFAULT 0,
    supplierid integer,
    CONSTRAINT chk_produk_harga CHECK ((harga_jual > (0)::numeric)),
    CONSTRAINT chk_produk_jumlah CHECK ((jumlah >= 0))
);


ALTER TABLE public.produk OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 24960)
-- Name: produk_produkid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.produk_produkid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.produk_produkid_seq OWNER TO postgres;

--
-- TOC entry 5167 (class 0 OID 0)
-- Dependencies: 225
-- Name: produk_produkid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.produk_produkid_seq OWNED BY public.produk.produkid;


--
-- TOC entry 230 (class 1259 OID 25005)
-- Name: purchase_order; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.purchase_order (
    poid integer NOT NULL,
    tanggal_po date NOT NULL,
    status_po character varying(20) NOT NULL,
    supplierid integer,
    karyawanid integer,
    CONSTRAINT chk_po_status CHECK (((status_po)::text = ANY ((ARRAY['Pending'::character varying, 'Approved'::character varying, 'Rejected'::character varying, 'Completed'::character varying])::text[])))
);


ALTER TABLE public.purchase_order OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 25004)
-- Name: purchase_order_poid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.purchase_order_poid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.purchase_order_poid_seq OWNER TO postgres;

--
-- TOC entry 5168 (class 0 OID 0)
-- Dependencies: 229
-- Name: purchase_order_poid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.purchase_order_poid_seq OWNED BY public.purchase_order.poid;


--
-- TOC entry 239 (class 1259 OID 25131)
-- Name: staf_toko; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.staf_toko (
    karyawanid integer NOT NULL,
    tokoid integer NOT NULL
);


ALTER TABLE public.staf_toko OWNER TO postgres;

--
-- TOC entry 236 (class 1259 OID 25087)
-- Name: stok_toko; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.stok_toko (
    stoktokoid integer NOT NULL,
    tgl_update_terakhir date NOT NULL,
    jumlah_stok integer NOT NULL,
    produkid integer,
    tokoid integer,
    CONSTRAINT chk_stok_jumlah CHECK ((jumlah_stok >= 0))
);


ALTER TABLE public.stok_toko OWNER TO postgres;

--
-- TOC entry 235 (class 1259 OID 25086)
-- Name: stok_toko_stoktokoid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.stok_toko_stoktokoid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.stok_toko_stoktokoid_seq OWNER TO postgres;

--
-- TOC entry 5169 (class 0 OID 0)
-- Dependencies: 235
-- Name: stok_toko_stoktokoid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.stok_toko_stoktokoid_seq OWNED BY public.stok_toko.stoktokoid;


--
-- TOC entry 222 (class 1259 OID 24931)
-- Name: supplier; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.supplier (
    supplierid integer NOT NULL,
    nama_supplier character varying(100) NOT NULL,
    alamat_kantor text,
    contact_person character varying(100),
    email_supplier character varying(100)
);


ALTER TABLE public.supplier OWNER TO postgres;

--
-- TOC entry 221 (class 1259 OID 24930)
-- Name: supplier_supplierid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.supplier_supplierid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.supplier_supplierid_seq OWNER TO postgres;

--
-- TOC entry 5170 (class 0 OID 0)
-- Dependencies: 221
-- Name: supplier_supplierid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.supplier_supplierid_seq OWNED BY public.supplier.supplierid;


--
-- TOC entry 233 (class 1259 OID 25047)
-- Name: surat_jalan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.surat_jalan (
    suratjalanid integer NOT NULL,
    tanggal_kirim date NOT NULL,
    status_pengiriman character varying(20) NOT NULL,
    tanggal_terima date,
    tokoid integer,
    karyawanid integer,
    CONSTRAINT chk_surat_jalan_status CHECK (((status_pengiriman)::text = ANY ((ARRAY['Proses'::character varying, 'Kirim'::character varying, 'Selesai'::character varying, 'Batal'::character varying])::text[])))
);


ALTER TABLE public.surat_jalan OWNER TO postgres;

--
-- TOC entry 232 (class 1259 OID 25046)
-- Name: surat_jalan_suratjalanid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.surat_jalan_suratjalanid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.surat_jalan_suratjalanid_seq OWNER TO postgres;

--
-- TOC entry 5171 (class 0 OID 0)
-- Dependencies: 232
-- Name: surat_jalan_suratjalanid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.surat_jalan_suratjalanid_seq OWNED BY public.surat_jalan.suratjalanid;


--
-- TOC entry 224 (class 1259 OID 24944)
-- Name: toko; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.toko (
    tokoid integer NOT NULL,
    nama_toko character varying(100) NOT NULL,
    alamat_toko text NOT NULL,
    no_telp_toko character varying(20),
    karyawanid integer
);


ALTER TABLE public.toko OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 24943)
-- Name: toko_tokoid_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.toko_tokoid_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.toko_tokoid_seq OWNER TO postgres;

--
-- TOC entry 5172 (class 0 OID 0)
-- Dependencies: 223
-- Name: toko_tokoid_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.toko_tokoid_seq OWNED BY public.toko.tokoid;


--
-- TOC entry 240 (class 1259 OID 25148)
-- Name: unit_imei; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unit_imei (
    imei character varying(15) NOT NULL,
    produkid integer NOT NULL,
    status_unit character varying(20) DEFAULT 'Gudang'::character varying NOT NULL,
    tokoid integer,
    suratjalanid integer,
    CONSTRAINT unit_imei_status_unit_check CHECK (((status_unit)::text = ANY ((ARRAY['Gudang'::character varying, 'Transit'::character varying, 'Toko'::character varying, 'Terjual'::character varying, 'Hilang'::character varying])::text[])))
);


ALTER TABLE public.unit_imei OWNER TO postgres;

--
-- TOC entry 4924 (class 2604 OID 25113)
-- Name: informasi_transfer int_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.informasi_transfer ALTER COLUMN int_id SET DEFAULT nextval('public.informasi_transfer_int_id_seq'::regclass);


--
-- TOC entry 4915 (class 2604 OID 24921)
-- Name: karyawan karyawanid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.karyawan ALTER COLUMN karyawanid SET DEFAULT nextval('public.karyawan_karyawanid_seq'::regclass);


--
-- TOC entry 4918 (class 2604 OID 24964)
-- Name: produk produkid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.produk ALTER COLUMN produkid SET DEFAULT nextval('public.produk_produkid_seq'::regclass);


--
-- TOC entry 4921 (class 2604 OID 25008)
-- Name: purchase_order poid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_order ALTER COLUMN poid SET DEFAULT nextval('public.purchase_order_poid_seq'::regclass);


--
-- TOC entry 4923 (class 2604 OID 25090)
-- Name: stok_toko stoktokoid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok_toko ALTER COLUMN stoktokoid SET DEFAULT nextval('public.stok_toko_stoktokoid_seq'::regclass);


--
-- TOC entry 4916 (class 2604 OID 24934)
-- Name: supplier supplierid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.supplier ALTER COLUMN supplierid SET DEFAULT nextval('public.supplier_supplierid_seq'::regclass);


--
-- TOC entry 4922 (class 2604 OID 25050)
-- Name: surat_jalan suratjalanid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.surat_jalan ALTER COLUMN suratjalanid SET DEFAULT nextval('public.surat_jalan_suratjalanid_seq'::regclass);


--
-- TOC entry 4917 (class 2604 OID 24947)
-- Name: toko tokoid; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.toko ALTER COLUMN tokoid SET DEFAULT nextval('public.toko_tokoid_seq'::regclass);


--
-- TOC entry 5147 (class 0 OID 24993)
-- Dependencies: 228
-- Data for Name: atribut; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.atribut (produkid, tipe) FROM stdin;
6	Charger
7	Kabel Data
8	Case HP
9	Tempered Glass
10	Powerbank
\.


--
-- TOC entry 5150 (class 0 OID 25025)
-- Dependencies: 231
-- Data for Name: detail_po; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.detail_po (poid, produkid, harga_satuan, jumlah_produk) FROM stdin;
1	1	10500000.00	10
2	2	2500000.00	15
3	3	4800000.00	12
4	4	5200000.00	8
5	5	13500000.00	5
\.


--
-- TOC entry 5153 (class 0 OID 25067)
-- Dependencies: 234
-- Data for Name: detail_surat_jalan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.detail_surat_jalan (suratjalanid, produkid, jumlah_kirim) FROM stdin;
1	1	5
2	2	10
5	5	3
6	11	2
7	13	1
\.


--
-- TOC entry 5146 (class 0 OID 24980)
-- Dependencies: 227
-- Data for Name: device; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.device (produkid, jenis_garansi, ram_storage) FROM stdin;
1	Resmi 1 Tahun	8GB / 256GB
3	Resmi 1 Tahun	8GB / 256GB
4	Resmi 1 Tahun	8GB / 256GB
2	Resmi 1 Tahun	8GB / 128GB
5	Resmi 1 Tahun	8GB / 128GB
11	Resmi 1 Tahun	8GB / 512GB
13	Resmi 1 Tahun	8GB / 128GB
\.


--
-- TOC entry 5157 (class 0 OID 25110)
-- Dependencies: 238
-- Data for Name: informasi_transfer; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.informasi_transfer (int_id, tanggal_int, jenis_int, dokumen_int, karyawanid) FROM stdin;
1	2026-11-12	Masuk	TRF-001.pdf	1
2	2026-11-12	Keluar	TRF-002.pdf	2
3	2026-11-13	Masuk	TRF-003.pdf	3
4	2026-11-13	Keluar	TRF-004.pdf	4
5	2026-11-14	Masuk	TRF-005.pdf	5
\.


--
-- TOC entry 5139 (class 0 OID 24918)
-- Dependencies: 220
-- Data for Name: karyawan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.karyawan (karyawanid, nama_karyawan, username, password, no_hp, jabatan, atasanid) FROM stdin;
1	Andi Pratama	andi01	hash_andi01	081234567801	Admin	\N
2	Budi Santoso	budi02	hash_budi02	081234567802	Manager	1
5	Eko Saputra	eko05	hash_eko05	081234567805	Supervisor	1
3	Citra Lestari	citra03	hash_citra03	081234567803	Staff	2
4	Dewi Anggraini	dewi04	hash_dewi04	081234567804	Staff	2
\.


--
-- TOC entry 5145 (class 0 OID 24961)
-- Dependencies: 226
-- Data for Name: produk; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.produk (produkid, display_name, model, kategori, harga_jual, poset_produk, jumlah, supplierid) FROM stdin;
6	Samsung 25W Charger	EP-TA800	Aksesori	250000.00	Fast charging adapter 25W	30	1
7	Xiaomi USB-C Cable	Mi Type-C Cable	Aksesori	75000.00	USB Type-C charging cable	50	2
8	Oppo Phone Case	OPPO A-Series Case	Aksesori	100000.00	Protective smartphone case	40	3
9	Vivo Tempered Glass	Vivo Screen Protector	Aksesori	50000.00	Tempered glass screen protector	60	4
10	Apple MagSafe Powerbank	MagSafe Battery Pack	Aksesori	1200000.00	Magnetic wireless powerbank	15	5
1	Samsung Galaxy S24	SM-S921B	Smartphone	12000000.00	Flagship Samsung	25	1
3	Oppo Reno 11	CPH2599	Smartphone	5500000.00	Mid-range Oppo	30	3
4	Vivo V30	V2318	Smartphone	6000000.00	Photography smartphone	20	4
5	iPhone 15	A3090	Smartphone	15000000.00	Apple flagship smartphone	15	5
2	Xiaomi Redmi Note 13	2312DRAABG	Smartphone	3000000.00	Mid-range Xiaomi	30	2
11	iPhone 16	A3287	Smartphone	16499000.00	Rak A1 - Smartphone Flagship Apple	11	5
13	iPhone 16	A3287	Smartphone	14499000.00	flagship	0	5
\.


--
-- TOC entry 5149 (class 0 OID 25005)
-- Dependencies: 230
-- Data for Name: purchase_order; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.purchase_order (poid, tanggal_po, status_po, supplierid, karyawanid) FROM stdin;
1	2026-11-01	Approved	1	1
2	2026-11-02	Pending	2	2
3	2026-11-03	Completed	3	3
4	2026-11-04	Rejected	4	4
5	2026-11-05	Approved	5	5
\.


--
-- TOC entry 5158 (class 0 OID 25131)
-- Dependencies: 239
-- Data for Name: staf_toko; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.staf_toko (karyawanid, tokoid) FROM stdin;
2	2
3	3
4	4
5	5
\.


--
-- TOC entry 5155 (class 0 OID 25087)
-- Dependencies: 236
-- Data for Name: stok_toko; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.stok_toko (stoktokoid, tgl_update_terakhir, jumlah_stok, produkid, tokoid) FROM stdin;
1	2026-11-12	10	1	1
3	2026-11-12	12	3	3
4	2026-11-12	8	4	4
5	2026-11-12	5	5	5
2	2026-12-01	25	2	2
7	2026-12-01	2	11	2
8	2026-12-01	1	13	2
\.


--
-- TOC entry 5141 (class 0 OID 24931)
-- Dependencies: 222
-- Data for Name: supplier; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.supplier (supplierid, nama_supplier, alamat_kantor, contact_person, email_supplier) FROM stdin;
1	PT Samsung Indonesia	Jakarta Selatan	Rizky	samsung@email.com
2	PT Xiaomi Indonesia	Jakarta Barat	Fajar	xiaomi@email.com
3	PT Oppo Indonesia	Tangerang	Dimas	oppo@email.com
4	PT Vivo Indonesia	Jakarta Pusat	Rina	vivo@email.com
5	PT Apple Indonesia	Jakarta Selatan	Kevin	apple@email.com
\.


--
-- TOC entry 5152 (class 0 OID 25047)
-- Dependencies: 233
-- Data for Name: surat_jalan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.surat_jalan (suratjalanid, tanggal_kirim, status_pengiriman, tanggal_terima, tokoid, karyawanid) FROM stdin;
1	2026-11-06	Selesai	2026-11-07	1	1
5	2026-11-10	Selesai	2026-11-11	5	5
2	2026-11-07	Selesai	2026-12-01	2	1
6	2026-12-01	Selesai	2026-12-01	2	1
7	2026-12-01	Selesai	2026-12-01	2	1
\.


--
-- TOC entry 5143 (class 0 OID 24944)
-- Dependencies: 224
-- Data for Name: toko; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.toko (tokoid, nama_toko, alamat_toko, no_telp_toko, karyawanid) FROM stdin;
1	Fonel Store Jakarta	Jl. Sudirman No. 10, Jakarta	0215551001	1
2	Fonel Store Bogor	Jl. Pajajaran No. 20, Bogor	02515551002	2
3	Fonel Store Depok	Jl. Margonda No. 30, Depok	0215551003	3
4	Fonel Store Bekasi	Jl. Ahmad Yani No. 40, Bekasi	0215551004	4
5	Fonel Store Tangerang	Jl. BSD Raya No. 50, Tangerang	0215551005	5
\.


--
-- TOC entry 5159 (class 0 OID 25148)
-- Dependencies: 240
-- Data for Name: unit_imei; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.unit_imei (imei, produkid, status_unit, tokoid, suratjalanid) FROM stdin;
351001000000001	1	Gudang	\N	\N
351001000000002	1	Gudang	\N	\N
351001000000003	1	Gudang	\N	\N
351001000000004	1	Gudang	\N	\N
351001000000005	1	Gudang	\N	\N
351001000000006	1	Gudang	\N	\N
351001000000007	1	Gudang	\N	\N
351001000000008	1	Gudang	\N	\N
351001000000009	1	Gudang	\N	\N
351001000000010	1	Gudang	\N	\N
351001000000011	1	Gudang	\N	\N
351001000000012	1	Gudang	\N	\N
351001000000013	1	Gudang	\N	\N
351001000000014	1	Gudang	\N	\N
351001000000015	1	Gudang	\N	\N
351001000000016	1	Gudang	\N	\N
351001000000017	1	Gudang	\N	\N
351001000000018	1	Gudang	\N	\N
351001000000019	1	Gudang	\N	\N
351001000000020	1	Gudang	\N	\N
351001000000021	1	Gudang	\N	\N
351001000000022	1	Gudang	\N	\N
351001000000023	1	Gudang	\N	\N
351001000000024	1	Gudang	\N	\N
351001000000025	1	Gudang	\N	\N
352002000000001	2	Gudang	\N	\N
352002000000002	2	Gudang	\N	\N
352002000000003	2	Gudang	\N	\N
352002000000004	2	Gudang	\N	\N
352002000000005	2	Gudang	\N	\N
352002000000006	2	Gudang	\N	\N
352002000000007	2	Gudang	\N	\N
352002000000008	2	Gudang	\N	\N
352002000000009	2	Gudang	\N	\N
352002000000010	2	Gudang	\N	\N
352002000000011	2	Gudang	\N	\N
352002000000012	2	Gudang	\N	\N
352002000000013	2	Gudang	\N	\N
352002000000014	2	Gudang	\N	\N
352002000000015	2	Gudang	\N	\N
352002000000016	2	Gudang	\N	\N
352002000000017	2	Gudang	\N	\N
352002000000018	2	Gudang	\N	\N
352002000000019	2	Gudang	\N	\N
352002000000020	2	Gudang	\N	\N
352002000000021	2	Gudang	\N	\N
352002000000022	2	Gudang	\N	\N
352002000000023	2	Gudang	\N	\N
352002000000024	2	Gudang	\N	\N
352002000000025	2	Gudang	\N	\N
352002000000026	2	Gudang	\N	\N
352002000000027	2	Gudang	\N	\N
352002000000028	2	Gudang	\N	\N
352002000000029	2	Gudang	\N	\N
352002000000030	2	Gudang	\N	\N
352002000000031	2	Gudang	\N	\N
352002000000032	2	Gudang	\N	\N
352002000000033	2	Gudang	\N	\N
352002000000034	2	Gudang	\N	\N
352002000000035	2	Gudang	\N	\N
352002000000036	2	Gudang	\N	\N
352002000000037	2	Gudang	\N	\N
352002000000038	2	Gudang	\N	\N
352002000000039	2	Gudang	\N	\N
352002000000040	2	Gudang	\N	\N
353003000000001	3	Gudang	\N	\N
353003000000002	3	Gudang	\N	\N
353003000000003	3	Gudang	\N	\N
353003000000004	3	Gudang	\N	\N
353003000000005	3	Gudang	\N	\N
353003000000006	3	Gudang	\N	\N
353003000000007	3	Gudang	\N	\N
353003000000008	3	Gudang	\N	\N
353003000000009	3	Gudang	\N	\N
353003000000010	3	Gudang	\N	\N
353003000000011	3	Gudang	\N	\N
353003000000012	3	Gudang	\N	\N
353003000000016	3	Gudang	\N	\N
353003000000017	3	Gudang	\N	\N
353003000000018	3	Gudang	\N	\N
353003000000019	3	Gudang	\N	\N
353003000000020	3	Gudang	\N	\N
353003000000021	3	Gudang	\N	\N
353003000000022	3	Gudang	\N	\N
353003000000023	3	Gudang	\N	\N
353003000000024	3	Gudang	\N	\N
353003000000025	3	Gudang	\N	\N
353003000000026	3	Gudang	\N	\N
353003000000027	3	Gudang	\N	\N
353003000000028	3	Gudang	\N	\N
353003000000029	3	Gudang	\N	\N
353003000000030	3	Gudang	\N	\N
354004000000001	4	Gudang	\N	\N
354004000000002	4	Gudang	\N	\N
354004000000003	4	Gudang	\N	\N
354004000000004	4	Gudang	\N	\N
354004000000005	4	Gudang	\N	\N
354004000000006	4	Gudang	\N	\N
354004000000007	4	Gudang	\N	\N
354004000000008	4	Gudang	\N	\N
354004000000009	4	Gudang	\N	\N
354004000000010	4	Gudang	\N	\N
354004000000011	4	Gudang	\N	\N
354004000000012	4	Gudang	\N	\N
354004000000013	4	Gudang	\N	\N
354004000000014	4	Gudang	\N	\N
354004000000015	4	Gudang	\N	\N
354004000000016	4	Gudang	\N	\N
354004000000017	4	Gudang	\N	\N
354004000000018	4	Gudang	\N	\N
354004000000019	4	Gudang	\N	\N
354004000000020	4	Gudang	\N	\N
355005000000001	5	Gudang	\N	\N
355005000000002	5	Gudang	\N	\N
355005000000006	5	Gudang	\N	\N
355005000000007	5	Gudang	\N	\N
355005000000008	5	Gudang	\N	\N
355005000000009	5	Gudang	\N	\N
355005000000010	5	Gudang	\N	\N
355005000000011	5	Gudang	\N	\N
355005000000012	5	Gudang	\N	\N
353003000000013	3	Hilang	\N	\N
355005000000003	5	Gudang	\N	\N
355005000000004	5	Gudang	\N	\N
355005000000005	5	Gudang	\N	\N
353003000000014	3	Gudang	\N	\N
353003000000015	3	Gudang	\N	\N
355005000000013	5	Gudang	\N	\N
355005000000014	5	Gudang	\N	\N
355005000000015	5	Gudang	\N	\N
351001100000001	1	Toko	1	\N
351001100000002	1	Toko	1	\N
351001100000003	1	Toko	1	\N
351001100000004	1	Toko	1	\N
351001100000005	1	Toko	1	\N
351001100000006	1	Toko	1	\N
351001100000007	1	Toko	1	\N
351001100000008	1	Toko	1	\N
351001100000009	1	Toko	1	\N
351001100000010	1	Toko	1	\N
352002200000001	2	Toko	2	\N
352002200000002	2	Toko	2	\N
352002200000003	2	Toko	2	\N
352002200000004	2	Toko	2	\N
352002200000005	2	Toko	2	\N
352002200000006	2	Toko	2	\N
352002200000007	2	Toko	2	\N
352002200000008	2	Toko	2	\N
352002200000009	2	Toko	2	\N
352002200000010	2	Toko	2	\N
352002200000011	2	Toko	2	\N
352002200000012	2	Toko	2	\N
352002200000013	2	Toko	2	\N
352002200000014	2	Toko	2	\N
352002200000015	2	Toko	2	\N
353003300000001	3	Toko	3	\N
353003300000002	3	Toko	3	\N
353003300000003	3	Toko	3	\N
353003300000004	3	Toko	3	\N
353003300000005	3	Toko	3	\N
353003300000006	3	Toko	3	\N
353003300000007	3	Toko	3	\N
353003300000008	3	Toko	3	\N
353003300000009	3	Toko	3	\N
353003300000010	3	Toko	3	\N
353003300000011	3	Toko	3	\N
353003300000012	3	Toko	3	\N
354004400000001	4	Toko	4	\N
354004400000002	4	Toko	4	\N
354004400000003	4	Toko	4	\N
354004400000004	4	Toko	4	\N
354004400000005	4	Toko	4	\N
354004400000006	4	Toko	4	\N
354004400000007	4	Toko	4	\N
354004400000008	4	Toko	4	\N
355005500000001	5	Toko	5	\N
355005500000002	5	Toko	5	\N
355005500000003	5	Toko	5	\N
355005500000004	5	Toko	5	\N
355005500000005	5	Toko	5	\N
356006000000003	11	Gudang	\N	\N
356006000000001	11	Toko	2	6
356006000000002	11	Toko	2	6
357891042183948	11	Gudang	\N	\N
358420193746250	11	Gudang	\N	\N
359104827361905	11	Gudang	\N	\N
357192837465123	11	Gudang	\N	\N
358903412876545	11	Gudang	\N	\N
359482716305989	11	Gudang	\N	\N
357654321098769	11	Gudang	\N	\N
358129384756107	11	Gudang	\N	\N
359018273645910	11	Gudang	\N	\N
357382910465732	11	Gudang	\N	\N
354102893746103	13	Toko	2	7
\.


--
-- TOC entry 5173 (class 0 OID 0)
-- Dependencies: 237
-- Name: informasi_transfer_int_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.informasi_transfer_int_id_seq', 5, true);


--
-- TOC entry 5174 (class 0 OID 0)
-- Dependencies: 219
-- Name: karyawan_karyawanid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.karyawan_karyawanid_seq', 5, true);


--
-- TOC entry 5175 (class 0 OID 0)
-- Dependencies: 225
-- Name: produk_produkid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.produk_produkid_seq', 13, true);


--
-- TOC entry 5176 (class 0 OID 0)
-- Dependencies: 229
-- Name: purchase_order_poid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.purchase_order_poid_seq', 5, true);


--
-- TOC entry 5177 (class 0 OID 0)
-- Dependencies: 235
-- Name: stok_toko_stoktokoid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.stok_toko_stoktokoid_seq', 8, true);


--
-- TOC entry 5178 (class 0 OID 0)
-- Dependencies: 221
-- Name: supplier_supplierid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.supplier_supplierid_seq', 5, true);


--
-- TOC entry 5179 (class 0 OID 0)
-- Dependencies: 232
-- Name: surat_jalan_suratjalanid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.surat_jalan_suratjalanid_seq', 8, true);


--
-- TOC entry 5180 (class 0 OID 0)
-- Dependencies: 223
-- Name: toko_tokoid_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.toko_tokoid_seq', 5, true);


--
-- TOC entry 4951 (class 2606 OID 24998)
-- Name: atribut atribut_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.atribut
    ADD CONSTRAINT atribut_pkey PRIMARY KEY (produkid);


--
-- TOC entry 4949 (class 2606 OID 24985)
-- Name: device device_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.device
    ADD CONSTRAINT device_pkey PRIMARY KEY (produkid);


--
-- TOC entry 4965 (class 2606 OID 25120)
-- Name: informasi_transfer informasi_transfer_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.informasi_transfer
    ADD CONSTRAINT informasi_transfer_pkey PRIMARY KEY (int_id);


--
-- TOC entry 4936 (class 2606 OID 24927)
-- Name: karyawan karyawan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.karyawan
    ADD CONSTRAINT karyawan_pkey PRIMARY KEY (karyawanid);


--
-- TOC entry 4938 (class 2606 OID 24929)
-- Name: karyawan karyawan_username_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.karyawan
    ADD CONSTRAINT karyawan_username_key UNIQUE (username);


--
-- TOC entry 4955 (class 2606 OID 25035)
-- Name: detail_po pk_detail_po; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_po
    ADD CONSTRAINT pk_detail_po PRIMARY KEY (poid, produkid);


--
-- TOC entry 4959 (class 2606 OID 25075)
-- Name: detail_surat_jalan pk_detail_surat_jalan; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_surat_jalan
    ADD CONSTRAINT pk_detail_surat_jalan PRIMARY KEY (suratjalanid, produkid);


--
-- TOC entry 4947 (class 2606 OID 24974)
-- Name: produk produk_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.produk
    ADD CONSTRAINT produk_pkey PRIMARY KEY (produkid);


--
-- TOC entry 4953 (class 2606 OID 25014)
-- Name: purchase_order purchase_order_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_order
    ADD CONSTRAINT purchase_order_pkey PRIMARY KEY (poid);


--
-- TOC entry 4967 (class 2606 OID 25137)
-- Name: staf_toko staf_toko_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.staf_toko
    ADD CONSTRAINT staf_toko_pkey PRIMARY KEY (karyawanid);


--
-- TOC entry 4961 (class 2606 OID 25096)
-- Name: stok_toko stok_toko_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok_toko
    ADD CONSTRAINT stok_toko_pkey PRIMARY KEY (stoktokoid);


--
-- TOC entry 4940 (class 2606 OID 24942)
-- Name: supplier supplier_email_supplier_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.supplier
    ADD CONSTRAINT supplier_email_supplier_key UNIQUE (email_supplier);


--
-- TOC entry 4942 (class 2606 OID 24940)
-- Name: supplier supplier_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.supplier
    ADD CONSTRAINT supplier_pkey PRIMARY KEY (supplierid);


--
-- TOC entry 4957 (class 2606 OID 25056)
-- Name: surat_jalan surat_jalan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.surat_jalan
    ADD CONSTRAINT surat_jalan_pkey PRIMARY KEY (suratjalanid);


--
-- TOC entry 4944 (class 2606 OID 24954)
-- Name: toko toko_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.toko
    ADD CONSTRAINT toko_pkey PRIMARY KEY (tokoid);


--
-- TOC entry 4969 (class 2606 OID 25157)
-- Name: unit_imei unit_imei_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unit_imei
    ADD CONSTRAINT unit_imei_pkey PRIMARY KEY (imei);


--
-- TOC entry 4963 (class 2606 OID 25098)
-- Name: stok_toko uq_stok_produk_toko; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok_toko
    ADD CONSTRAINT uq_stok_produk_toko UNIQUE (produkid, tokoid);


--
-- TOC entry 4945 (class 1259 OID 25175)
-- Name: idx_produk_aksesoris_name_unique; Type: INDEX; Schema: public; Owner: postgres
--

CREATE UNIQUE INDEX idx_produk_aksesoris_name_unique ON public.produk USING btree (lower(TRIM(BOTH FROM display_name))) WHERE ((kategori)::text = 'Aksesoris'::text);


--
-- TOC entry 4974 (class 2606 OID 24999)
-- Name: atribut fk_atribut_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.atribut
    ADD CONSTRAINT fk_atribut_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid);


--
-- TOC entry 4977 (class 2606 OID 25036)
-- Name: detail_po fk_detail_po_po; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_po
    ADD CONSTRAINT fk_detail_po_po FOREIGN KEY (poid) REFERENCES public.purchase_order(poid);


--
-- TOC entry 4978 (class 2606 OID 25041)
-- Name: detail_po fk_detail_po_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_po
    ADD CONSTRAINT fk_detail_po_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid);


--
-- TOC entry 4981 (class 2606 OID 25076)
-- Name: detail_surat_jalan fk_detail_surat_jalan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_surat_jalan
    ADD CONSTRAINT fk_detail_surat_jalan FOREIGN KEY (suratjalanid) REFERENCES public.surat_jalan(suratjalanid);


--
-- TOC entry 4982 (class 2606 OID 25081)
-- Name: detail_surat_jalan fk_detail_surat_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_surat_jalan
    ADD CONSTRAINT fk_detail_surat_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid);


--
-- TOC entry 4973 (class 2606 OID 24988)
-- Name: device fk_device_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.device
    ADD CONSTRAINT fk_device_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid);


--
-- TOC entry 4975 (class 2606 OID 25020)
-- Name: purchase_order fk_po_karyawan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_order
    ADD CONSTRAINT fk_po_karyawan FOREIGN KEY (karyawanid) REFERENCES public.karyawan(karyawanid);


--
-- TOC entry 4976 (class 2606 OID 25015)
-- Name: purchase_order fk_po_supplier; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_order
    ADD CONSTRAINT fk_po_supplier FOREIGN KEY (supplierid) REFERENCES public.supplier(supplierid);


--
-- TOC entry 4972 (class 2606 OID 24975)
-- Name: produk fk_produk_supplier; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.produk
    ADD CONSTRAINT fk_produk_supplier FOREIGN KEY (supplierid) REFERENCES public.supplier(supplierid);


--
-- TOC entry 4983 (class 2606 OID 25099)
-- Name: stok_toko fk_stok_produk; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok_toko
    ADD CONSTRAINT fk_stok_produk FOREIGN KEY (produkid) REFERENCES public.produk(produkid);


--
-- TOC entry 4984 (class 2606 OID 25104)
-- Name: stok_toko fk_stok_toko; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stok_toko
    ADD CONSTRAINT fk_stok_toko FOREIGN KEY (tokoid) REFERENCES public.toko(tokoid);


--
-- TOC entry 4979 (class 2606 OID 25062)
-- Name: surat_jalan fk_surat_jalan_karyawan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.surat_jalan
    ADD CONSTRAINT fk_surat_jalan_karyawan FOREIGN KEY (karyawanid) REFERENCES public.karyawan(karyawanid);


--
-- TOC entry 4980 (class 2606 OID 25057)
-- Name: surat_jalan fk_surat_jalan_toko; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.surat_jalan
    ADD CONSTRAINT fk_surat_jalan_toko FOREIGN KEY (tokoid) REFERENCES public.toko(tokoid);


--
-- TOC entry 4971 (class 2606 OID 24955)
-- Name: toko fk_toko_karyawan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.toko
    ADD CONSTRAINT fk_toko_karyawan FOREIGN KEY (karyawanid) REFERENCES public.karyawan(karyawanid);


--
-- TOC entry 4985 (class 2606 OID 25121)
-- Name: informasi_transfer fk_transfer_karyawan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.informasi_transfer
    ADD CONSTRAINT fk_transfer_karyawan FOREIGN KEY (karyawanid) REFERENCES public.karyawan(karyawanid);


--
-- TOC entry 4970 (class 2606 OID 25126)
-- Name: karyawan karyawan_atasanid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.karyawan
    ADD CONSTRAINT karyawan_atasanid_fkey FOREIGN KEY (atasanid) REFERENCES public.karyawan(karyawanid);


--
-- TOC entry 4986 (class 2606 OID 25138)
-- Name: staf_toko staf_toko_karyawanid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.staf_toko
    ADD CONSTRAINT staf_toko_karyawanid_fkey FOREIGN KEY (karyawanid) REFERENCES public.karyawan(karyawanid);


--
-- TOC entry 4987 (class 2606 OID 25143)
-- Name: staf_toko staf_toko_tokoid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.staf_toko
    ADD CONSTRAINT staf_toko_tokoid_fkey FOREIGN KEY (tokoid) REFERENCES public.toko(tokoid);


--
-- TOC entry 4988 (class 2606 OID 25158)
-- Name: unit_imei unit_imei_produkid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unit_imei
    ADD CONSTRAINT unit_imei_produkid_fkey FOREIGN KEY (produkid) REFERENCES public.produk(produkid);


--
-- TOC entry 4989 (class 2606 OID 25168)
-- Name: unit_imei unit_imei_suratjalanid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unit_imei
    ADD CONSTRAINT unit_imei_suratjalanid_fkey FOREIGN KEY (suratjalanid) REFERENCES public.surat_jalan(suratjalanid);


--
-- TOC entry 4990 (class 2606 OID 25163)
-- Name: unit_imei unit_imei_tokoid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unit_imei
    ADD CONSTRAINT unit_imei_tokoid_fkey FOREIGN KEY (tokoid) REFERENCES public.toko(tokoid);


-- Completed on 2026-12-01 15:21:35

--
-- PostgreSQL database dump complete
--

\unrestrict DEH8BnsfHI45Ad3JbKepEt6jmSmOwE3QXd2Z8iIXBywFzSJLLcpl3aPCKpYiv50

