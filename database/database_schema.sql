--
-- PostgreSQL database dump
--

\restrict mwWb3YCcSQ4B9ZnYQtgYIdPzpRddGkTcZEKLeeJKbt6AAmwpY427U3SudC7eTlA

-- Dumped from database version 19.0
-- Dumped by pg_dump version 19.0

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

--
-- Name: update_updated_at(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.update_updated_at() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;


ALTER FUNCTION public.update_updated_at() OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: admin; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.admin (
    id bigint NOT NULL,
    email character varying(150) NOT NULL,
    password_hash text NOT NULL,
    nama character varying(150) NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.admin OWNER TO postgres;

--
-- Name: admin_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.admin ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.admin_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: kegiatan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kegiatan (
    id bigint NOT NULL,
    judul character varying(200) NOT NULL,
    deskripsi text,
    tanggal_kegiatan date NOT NULL,
    waktu_mulai time without time zone,
    waktu_selesai time without time zone,
    lokasi character varying(200),
    gambar character varying(255),
    dibuat_oleh bigint NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT chk_kegiatan_waktu CHECK (((waktu_mulai IS NULL) OR (waktu_selesai IS NULL) OR (waktu_selesai > waktu_mulai)))
);


ALTER TABLE public.kegiatan OWNER TO postgres;

--
-- Name: kegiatan_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.kegiatan ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.kegiatan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: kehadiran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kehadiran (
    id bigint NOT NULL,
    kegiatan_id bigint NOT NULL,
    nama_peserta character varying(150) NOT NULL,
    email character varying(150),
    no_telepon character varying(20),
    waktu_hadir timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
    status character varying(20) DEFAULT 'hadir'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT chk_kehadiran_status CHECK (((status)::text = ANY ((ARRAY['hadir'::character varying, 'izin'::character varying, 'tidak_hadir'::character varying])::text[])))
);


ALTER TABLE public.kehadiran OWNER TO postgres;

--
-- Name: kehadiran_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.kehadiran ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.kehadiran_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: pendaftaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pendaftaran (
    id bigint NOT NULL,
    kegiatan_id bigint NOT NULL,
    nama_pendaftar character varying(150) NOT NULL,
    email character varying(150) NOT NULL,
    no_telepon character varying(20),
    jumlah_peserta integer DEFAULT 1 NOT NULL,
    catatan text,
    status character varying(20) DEFAULT 'menunggu'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT chk_jumlah_peserta CHECK ((jumlah_peserta > 0)),
    CONSTRAINT chk_pendaftaran_status CHECK (((status)::text = ANY ((ARRAY['menunggu'::character varying, 'diterima'::character varying, 'ditolak'::character varying])::text[])))
);


ALTER TABLE public.pendaftaran OWNER TO postgres;

--
-- Name: pendaftaran_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.pendaftaran ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.pendaftaran_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: petugas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.petugas (
    id bigint NOT NULL,
    nama character varying(150) NOT NULL,
    email character varying(150),
    no_telepon character varying(20),
    kategori character varying(100),
    status character varying(20) DEFAULT 'aktif'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT chk_petugas_status CHECK (((status)::text = ANY ((ARRAY['aktif'::character varying, 'tidak_aktif'::character varying])::text[])))
);


ALTER TABLE public.petugas OWNER TO postgres;

--
-- Name: petugas_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.petugas ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.petugas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: tugas_petugas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tugas_petugas (
    id bigint NOT NULL,
    kegiatan_id bigint NOT NULL,
    petugas_id bigint NOT NULL,
    peran character varying(100) NOT NULL,
    keterangan text,
    status character varying(20) DEFAULT 'ditugaskan'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT chk_tugas_petugas_status CHECK (((status)::text = ANY ((ARRAY['ditugaskan'::character varying, 'selesai'::character varying, 'dibatalkan'::character varying])::text[])))
);


ALTER TABLE public.tugas_petugas OWNER TO postgres;

--
-- Name: tugas_petugas_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.tugas_petugas ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.tugas_petugas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: warta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.warta (
    id bigint NOT NULL,
    judul character varying(150) NOT NULL,
    tanggal_minggu date NOT NULL,
    isi text,
    gambar character varying(255),
    file_pdf character varying(255) NOT NULL,
    dibuat_oleh bigint NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.warta OWNER TO postgres;

--
-- Name: warta_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.warta ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.warta_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: admin admin_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_email_key UNIQUE (email);


--
-- Name: admin admin_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_pkey PRIMARY KEY (id);


--
-- Name: kegiatan kegiatan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kegiatan
    ADD CONSTRAINT kegiatan_pkey PRIMARY KEY (id);


--
-- Name: kehadiran kehadiran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kehadiran
    ADD CONSTRAINT kehadiran_pkey PRIMARY KEY (id);


--
-- Name: pendaftaran pendaftaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_pkey PRIMARY KEY (id);


--
-- Name: petugas petugas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.petugas
    ADD CONSTRAINT petugas_pkey PRIMARY KEY (id);


--
-- Name: tugas_petugas tugas_petugas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tugas_petugas
    ADD CONSTRAINT tugas_petugas_pkey PRIMARY KEY (id);


--
-- Name: warta warta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.warta
    ADD CONSTRAINT warta_pkey PRIMARY KEY (id);


--
-- Name: idx_kegiatan_dibuat_oleh; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_kegiatan_dibuat_oleh ON public.kegiatan USING btree (dibuat_oleh);


--
-- Name: idx_kehadiran_kegiatan_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_kehadiran_kegiatan_id ON public.kehadiran USING btree (kegiatan_id);


--
-- Name: idx_pendaftaran_kegiatan_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pendaftaran_kegiatan_id ON public.pendaftaran USING btree (kegiatan_id);


--
-- Name: idx_tugas_petugas_kegiatan_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_tugas_petugas_kegiatan_id ON public.tugas_petugas USING btree (kegiatan_id);


--
-- Name: idx_tugas_petugas_petugas_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_tugas_petugas_petugas_id ON public.tugas_petugas USING btree (petugas_id);


--
-- Name: idx_warta_dibuat_oleh; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_warta_dibuat_oleh ON public.warta USING btree (dibuat_oleh);


--
-- Name: kegiatan trg_kegiatan_updated_at; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_kegiatan_updated_at BEFORE UPDATE ON public.kegiatan FOR EACH ROW EXECUTE FUNCTION public.update_updated_at();


--
-- Name: petugas trg_petugas_updated_at; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_petugas_updated_at BEFORE UPDATE ON public.petugas FOR EACH ROW EXECUTE FUNCTION public.update_updated_at();


--
-- Name: tugas_petugas trg_tugas_petugas_updated_at; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_tugas_petugas_updated_at BEFORE UPDATE ON public.tugas_petugas FOR EACH ROW EXECUTE FUNCTION public.update_updated_at();


--
-- Name: warta trg_warta_updated_at; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_warta_updated_at BEFORE UPDATE ON public.warta FOR EACH ROW EXECUTE FUNCTION public.update_updated_at();


--
-- Name: kegiatan fk_kegiatan_admin; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kegiatan
    ADD CONSTRAINT fk_kegiatan_admin FOREIGN KEY (dibuat_oleh) REFERENCES public.admin(id) ON DELETE RESTRICT;


--
-- Name: kehadiran fk_kehadiran_kegiatan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kehadiran
    ADD CONSTRAINT fk_kehadiran_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES public.kegiatan(id) ON DELETE RESTRICT;


--
-- Name: pendaftaran fk_pendaftaran_kegiatan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT fk_pendaftaran_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES public.kegiatan(id) ON DELETE RESTRICT;


--
-- Name: tugas_petugas fk_tugas_kegiatan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tugas_petugas
    ADD CONSTRAINT fk_tugas_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES public.kegiatan(id) ON DELETE RESTRICT;


--
-- Name: tugas_petugas fk_tugas_petugas; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tugas_petugas
    ADD CONSTRAINT fk_tugas_petugas FOREIGN KEY (petugas_id) REFERENCES public.petugas(id) ON DELETE RESTRICT;


--
-- Name: warta fk_warta_admin; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.warta
    ADD CONSTRAINT fk_warta_admin FOREIGN KEY (dibuat_oleh) REFERENCES public.admin(id) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict mwWb3YCcSQ4B9ZnYQtgYIdPzpRddGkTcZEKLeeJKbt6AAmwpY427U3SudC7eTlA

