-- =====================================================================
-- GAMEZONE - Migration: Affiliate links + Sponsored posts
-- Date: 2026-12-12
-- Purpose: add columns added since the first shipped schema.
--   - games.affiliate_url (game-level affiliate CTA on the game page)
--   - blog_posts.is_sponsored, blog_posts.sponsor_url (sponsored articles)
--
-- Run BEFORE loading the latest code on an already-installed site:
--   phpMyAdmin -> SQL tab -> paste -> Run
-- (or: mysql -u root -p gamezone < database/migrations/2026-12-12_monetization.sql)
-- The app also validates these in database/gamezone.sql — fresh installs
-- get them by importing the dump directly.
-- =====================================================================

-- ADD COLUMN IF NOT EXISTS (MariaDB 10.0.2+ / MySQL 8.0+) — safe to re-run.
ALTER TABLE games
  ADD COLUMN IF NOT EXISTS affiliate_url varchar(500) DEFAULT NULL AFTER meta_description;

ALTER TABLE blog_posts
  ADD COLUMN IF NOT EXISTS is_sponsored tinyint(1) NOT NULL DEFAULT 0 AFTER updated_at,
  ADD COLUMN IF NOT EXISTS sponsor_url varchar(500) DEFAULT NULL AFTER is_sponsored;
