-- WARNING: This schema is for context only and is not meant to be run.
-- Table order and constraints may not be valid for execution.

CREATE TABLE public.login_attempts (
  ip text NOT NULL,
  waktu bigint NOT NULL
);
CREATE TABLE public.presensi (
  id integer NOT NULL DEFAULT nextval('presensi_id_seq'::regclass),
  tanggal text NOT NULL,
  kegiatan_id integer NOT NULL,
  jumlah integer NOT NULL DEFAULT 0,
  catatan text,
  dicatat_oleh text,
  updated_at text,
  CONSTRAINT presensi_pkey PRIMARY KEY (id)
);
CREATE TABLE public.sesi (
  id text NOT NULL,
  data text NOT NULL,
  diubah bigint NOT NULL,
  CONSTRAINT sesi_pkey PRIMARY KEY (id)
);
CREATE TABLE public.users (
  id integer NOT NULL DEFAULT nextval('users_id_seq'::regclass),
  username text NOT NULL UNIQUE,
  password_hash text NOT NULL,
  created_at text,
  CONSTRAINT users_pkey PRIMARY KEY (id)
);
CREATE TABLE public.kegiatan (
  id integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  nama text NOT NULL,
  kelompok text NOT NULL,
  urutan integer NOT NULL DEFAULT 0,
  aktif integer NOT NULL DEFAULT 1,
  CONSTRAINT kegiatan_pkey PRIMARY KEY (id)
);