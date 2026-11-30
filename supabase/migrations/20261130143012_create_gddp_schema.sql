/*
# Giáo dục địa phương — Database schema

Creates the full schema for a local-education e-book platform (Tuyên Quang).
This is a multi-user app with admin/editor roles, so it uses Supabase auth.

## 1. New Tables

- **profiles** — extends auth.users with role (admin / bien_tap / kiem_duyet) and full_name.
- **grades** — grades 1–12, lookup table.
- **topics** — thematic topics (history, culture, geography, etc.).
- **books** — e-books with source_type (nguon = original source, hop_nhat = compiled),
  editorial status (nhap → cho_duyet → da_duyet → da_xuat_ban), grade and topic links.
- **book_versions** — JSON snapshots of book content for version history.
- **pages** — individual pages within a book, with JSON block content and review flag.
- **media** — images, videos, audio linked to books or pages.
- **places** — geographic places with lat/lng, verification status.
- **page_places** — many-to-many link between pages and places.
- **questions** — Q&A bank linked to books/pages, with editorial status.
- **home_sections** — configurable home page sections (hero, stats, grades, books, etc.).
- **audit_log** — records all admin actions.

## 2. Security

- RLS enabled on every table.
- Public tables (grades, topics, books, pages, media, places, questions, home_sections)
  are readable by anon + authenticated (public site visitors can read published content).
- Write operations on content tables require authenticated users (editors/admins).
- profiles, book_versions, audit_log are authenticated-only.
- All policies use auth.uid() for ownership/role checks.
*/

-- ============ PROFILES ============
CREATE TABLE IF NOT EXISTS profiles (
  id uuid PRIMARY KEY REFERENCES auth.users(id) ON DELETE CASCADE,
  full_name text NOT NULL DEFAULT '',
  role text NOT NULL DEFAULT 'bien_tap' CHECK (role IN ('admin','bien_tap','kiem_duyet')),
  created_at timestamptz DEFAULT now()
);

ALTER TABLE profiles ENABLE ROW LEVEL SECURITY;

GRANT SELECT, INSERT, UPDATE, DELETE ON profiles TO authenticated;

DROP POLICY IF EXISTS "profiles_select_own" ON profiles;
CREATE POLICY "profiles_select_own" ON profiles FOR SELECT
TO authenticated USING (auth.uid() = id);

DROP POLICY IF EXISTS "profiles_insert_own" ON profiles;
CREATE POLICY "profiles_insert_own" ON profiles FOR INSERT
TO authenticated WITH CHECK (auth.uid() = id);

DROP POLICY IF EXISTS "profiles_update_own" ON profiles;
CREATE POLICY "profiles_update_own" ON profiles FOR UPDATE
TO authenticated USING (auth.uid() = id) WITH CHECK (auth.uid() = id);

DROP POLICY IF EXISTS "profiles_admin_select_all" ON profiles;
CREATE POLICY "profiles_admin_select_all" ON profiles FOR SELECT
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "profiles_admin_update" ON profiles;
CREATE POLICY "profiles_admin_update" ON profiles FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "profiles_admin_delete" ON profiles;
CREATE POLICY "profiles_admin_delete" ON profiles FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ GRADES ============
CREATE TABLE IF NOT EXISTS grades (
  id smallint PRIMARY KEY,
  name text NOT NULL
);

ALTER TABLE grades ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON grades TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON grades TO authenticated;

DROP POLICY IF EXISTS "grades_select_all" ON grades;
CREATE POLICY "grades_select_all" ON grades FOR SELECT
TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "grades_admin_write" ON grades;
CREATE POLICY "grades_admin_write" ON grades FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "grades_admin_update" ON grades;
CREATE POLICY "grades_admin_update" ON grades FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "grades_admin_delete" ON grades;
CREATE POLICY "grades_admin_delete" ON grades FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ TOPICS ============
CREATE TABLE IF NOT EXISTS topics (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  title text NOT NULL,
  slug text NOT NULL UNIQUE,
  description text
);

ALTER TABLE topics ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON topics TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON topics TO authenticated;

DROP POLICY IF EXISTS "topics_select_all" ON topics;
CREATE POLICY "topics_select_all" ON topics FOR SELECT
TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "topics_staff_insert" ON topics;
CREATE POLICY "topics_staff_insert" ON topics FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap'))
);

DROP POLICY IF EXISTS "topics_staff_update" ON topics;
CREATE POLICY "topics_staff_update" ON topics FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap'))
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap'))
);

DROP POLICY IF EXISTS "topics_staff_delete" ON topics;
CREATE POLICY "topics_staff_delete" ON topics FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap'))
);

-- ============ BOOKS ============
CREATE TABLE IF NOT EXISTS books (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  title text NOT NULL,
  source_type text NOT NULL DEFAULT 'hop_nhat' CHECK (source_type IN ('nguon','hop_nhat')),
  source_ref text,
  grade_id smallint REFERENCES grades(id),
  topic_id uuid REFERENCES topics(id) ON DELETE SET NULL,
  cover_image text,
  description text,
  status text NOT NULL DEFAULT 'nhap' CHECK (status IN ('nhap','cho_duyet','da_duyet','da_xuat_ban')),
  created_by uuid REFERENCES auth.users(id),
  created_at timestamptz DEFAULT now(),
  updated_at timestamptz DEFAULT now()
);

ALTER TABLE books ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON books TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON books TO authenticated;

DROP POLICY IF EXISTS "books_select_public" ON books;
CREATE POLICY "books_select_public" ON books FOR SELECT
TO anon, authenticated USING (
  status IN ('da_duyet','da_xuat_ban')
  OR EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "books_staff_insert" ON books;
CREATE POLICY "books_staff_insert" ON books FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "books_staff_update" ON books;
CREATE POLICY "books_staff_update" ON books FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "books_staff_delete" ON books;
CREATE POLICY "books_staff_delete" ON books FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ BOOK VERSIONS ============
CREATE TABLE IF NOT EXISTS book_versions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  book_id uuid NOT NULL REFERENCES books(id) ON DELETE CASCADE,
  snapshot jsonb NOT NULL,
  note text,
  created_by uuid REFERENCES auth.users(id),
  created_at timestamptz DEFAULT now()
);

ALTER TABLE book_versions ENABLE ROW LEVEL SECURITY;

GRANT SELECT, INSERT, DELETE ON book_versions TO authenticated;

DROP POLICY IF EXISTS "book_versions_select_staff" ON book_versions;
CREATE POLICY "book_versions_select_staff" ON book_versions FOR SELECT
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "book_versions_insert_staff" ON book_versions;
CREATE POLICY "book_versions_insert_staff" ON book_versions FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "book_versions_delete_admin" ON book_versions;
CREATE POLICY "book_versions_delete_admin" ON book_versions FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ PAGES ============
CREATE TABLE IF NOT EXISTS pages (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  book_id uuid NOT NULL REFERENCES books(id) ON DELETE CASCADE,
  page_no int NOT NULL,
  title text,
  content jsonb,
  status text NOT NULL DEFAULT 'nhap' CHECK (status IN ('nhap','cho_duyet','da_duyet','da_xuat_ban')),
  needs_review boolean DEFAULT false,
  UNIQUE (book_id, page_no)
);

ALTER TABLE pages ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON pages TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON pages TO authenticated;

DROP POLICY IF EXISTS "pages_select_public" ON pages;
CREATE POLICY "pages_select_public" ON pages FOR SELECT
TO anon, authenticated USING (
  EXISTS (
    SELECT 1 FROM books b
    WHERE b.id = pages.book_id
    AND b.status IN ('da_duyet','da_xuat_ban')
  )
  OR EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "pages_staff_insert" ON pages;
CREATE POLICY "pages_staff_insert" ON pages FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "pages_staff_update" ON pages;
CREATE POLICY "pages_staff_update" ON pages FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "pages_staff_delete" ON pages;
CREATE POLICY "pages_staff_delete" ON pages FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

-- ============ MEDIA ============
CREATE TABLE IF NOT EXISTS media (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  book_id uuid REFERENCES books(id) ON DELETE CASCADE,
  page_id uuid REFERENCES pages(id) ON DELETE CASCADE,
  type text NOT NULL CHECK (type IN ('image','video','audio')),
  url text NOT NULL,
  caption text,
  source text,
  is_original boolean DEFAULT true,
  created_at timestamptz DEFAULT now()
);

ALTER TABLE media ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON media TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON media TO authenticated;

DROP POLICY IF EXISTS "media_select_public" ON media;
CREATE POLICY "media_select_public" ON media FOR SELECT
TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "media_staff_insert" ON media;
CREATE POLICY "media_staff_insert" ON media FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "media_staff_update" ON media;
CREATE POLICY "media_staff_update" ON media FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "media_staff_delete" ON media;
CREATE POLICY "media_staff_delete" ON media FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

-- ============ PLACES ============
CREATE TABLE IF NOT EXISTS places (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL,
  lat numeric(10,7) NOT NULL,
  lng numeric(10,7) NOT NULL,
  address text,
  aliases text,
  verified boolean DEFAULT false,
  description text
);

ALTER TABLE places ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON places TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON places TO authenticated;

DROP POLICY IF EXISTS "places_select_public" ON places;
CREATE POLICY "places_select_public" ON places FOR SELECT
TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "places_staff_insert" ON places;
CREATE POLICY "places_staff_insert" ON places FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "places_staff_update" ON places;
CREATE POLICY "places_staff_update" ON places FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "places_staff_delete" ON places;
CREATE POLICY "places_staff_delete" ON places FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ PAGE PLACES ============
CREATE TABLE IF NOT EXISTS page_places (
  page_id uuid NOT NULL REFERENCES pages(id) ON DELETE CASCADE,
  place_id uuid NOT NULL REFERENCES places(id) ON DELETE CASCADE,
  PRIMARY KEY (page_id, place_id)
);

ALTER TABLE page_places ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON page_places TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON page_places TO authenticated;

DROP POLICY IF EXISTS "page_places_select_public" ON page_places;
CREATE POLICY "page_places_select_public" ON page_places FOR SELECT
TO anon, authenticated USING (true);

DROP POLICY IF EXISTS "page_places_staff_insert" ON page_places;
CREATE POLICY "page_places_staff_insert" ON page_places FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "page_places_staff_delete" ON page_places;
CREATE POLICY "page_places_staff_delete" ON page_places FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

-- ============ QUESTIONS ============
CREATE TABLE IF NOT EXISTS questions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  book_id uuid REFERENCES books(id) ON DELETE CASCADE,
  page_id uuid REFERENCES pages(id) ON DELETE CASCADE,
  question text NOT NULL,
  answer text NOT NULL,
  explanation text,
  source text,
  status text NOT NULL DEFAULT 'nhap' CHECK (status IN ('nhap','cho_duyet','da_duyet')),
  created_at timestamptz DEFAULT now()
);

ALTER TABLE questions ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON questions TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON questions TO authenticated;

DROP POLICY IF EXISTS "questions_select_public" ON questions;
CREATE POLICY "questions_select_public" ON questions FOR SELECT
TO anon, authenticated USING (
  status = 'da_duyet'
  OR EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "questions_staff_insert" ON questions;
CREATE POLICY "questions_staff_insert" ON questions FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "questions_staff_update" ON questions;
CREATE POLICY "questions_staff_update" ON questions FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "questions_staff_delete" ON questions;
CREATE POLICY "questions_staff_delete" ON questions FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ HOME SECTIONS ============
CREATE TABLE IF NOT EXISTS home_sections (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  type text NOT NULL,
  title text,
  subtitle text,
  body jsonb,
  image text,
  video_url text,
  link_url text,
  link_text text,
  sort_no int NOT NULL DEFAULT 0,
  visible boolean NOT NULL DEFAULT true
);

ALTER TABLE home_sections ENABLE ROW LEVEL SECURITY;

GRANT SELECT ON home_sections TO anon, authenticated;
GRANT INSERT, UPDATE, DELETE ON home_sections TO authenticated;

DROP POLICY IF EXISTS "home_sections_select_public" ON home_sections;
CREATE POLICY "home_sections_select_public" ON home_sections FOR SELECT
TO anon, authenticated USING (visible = true);

DROP POLICY IF EXISTS "home_sections_admin_select_all" ON home_sections;
CREATE POLICY "home_sections_admin_select_all" ON home_sections FOR SELECT
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "home_sections_admin_insert" ON home_sections;
CREATE POLICY "home_sections_admin_insert" ON home_sections FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "home_sections_admin_update" ON home_sections;
CREATE POLICY "home_sections_admin_update" ON home_sections FOR UPDATE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
) WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

DROP POLICY IF EXISTS "home_sections_admin_delete" ON home_sections;
CREATE POLICY "home_sections_admin_delete" ON home_sections FOR DELETE
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role = 'admin')
);

-- ============ AUDIT LOG ============
CREATE TABLE IF NOT EXISTS audit_log (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id uuid REFERENCES auth.users(id),
  action text NOT NULL,
  entity text NOT NULL,
  entity_id uuid,
  detail text,
  created_at timestamptz DEFAULT now()
);

ALTER TABLE audit_log ENABLE ROW LEVEL SECURITY;

GRANT SELECT, INSERT ON audit_log TO authenticated;

DROP POLICY IF EXISTS "audit_log_select_staff" ON audit_log;
CREATE POLICY "audit_log_select_staff" ON audit_log FOR SELECT
TO authenticated USING (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid() AND p.role IN ('admin','bien_tap','kiem_duyet'))
);

DROP POLICY IF EXISTS "audit_log_insert_staff" ON audit_log;
CREATE POLICY "audit_log_insert_staff" ON audit_log FOR INSERT
TO authenticated WITH CHECK (
  EXISTS (SELECT 1 FROM profiles p WHERE p.id = auth.uid())
);

-- ============ INDEXES ============
CREATE INDEX IF NOT EXISTS idx_books_grade ON books(grade_id);
CREATE INDEX IF NOT EXISTS idx_books_status ON books(status);
CREATE INDEX IF NOT EXISTS idx_books_topic ON books(topic_id);
CREATE INDEX IF NOT EXISTS idx_pages_book ON pages(book_id, page_no);
CREATE INDEX IF NOT EXISTS idx_media_book ON media(book_id);
CREATE INDEX IF NOT EXISTS idx_media_page ON media(page_id);
CREATE INDEX IF NOT EXISTS idx_questions_book ON questions(book_id);
CREATE INDEX IF NOT EXISTS idx_questions_page ON questions(page_id);
CREATE INDEX IF NOT EXISTS idx_book_versions_book ON book_versions(book_id);
CREATE INDEX IF NOT EXISTS idx_audit_log_created ON audit_log(created_at DESC);

-- ============ TRIGGER: auto-create profile on signup ============
CREATE OR REPLACE FUNCTION handle_new_user()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
  INSERT INTO public.profiles (id, full_name, role)
  VALUES (new.id, COALESCE(new.raw_user_meta_data->>'full_name', ''), 'bien_tap')
  ON CONFLICT (id) DO NOTHING;
  RETURN new;
END;
$$;

DROP TRIGGER IF EXISTS on_auth_user_created ON auth.users;
CREATE TRIGGER on_auth_user_created
  AFTER INSERT ON auth.users
  FOR EACH ROW EXECUTE FUNCTION handle_new_user();

-- ============ TRIGGER: update books.updated_at ============
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
  new.updated_at = now();
  RETURN new;
END;
$$;

DROP TRIGGER IF EXISTS books_updated_at ON books;
CREATE TRIGGER books_updated_at
  BEFORE UPDATE ON books
  FOR EACH ROW EXECUTE FUNCTION update_updated_at();
