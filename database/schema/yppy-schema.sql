-- Esquema do banco do novo yppy.com.br
-- Gerado a partir de database/migrations em 2026-12-01 21:50
-- NÃO edite à mão: altere as migrations e gere de novo.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 0001_01_01_000000_create_users_table
create table `users` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `email` varchar(255) not null, `email_verified_at` timestamp null, `password` varchar(255) not null, `remember_token` varchar(100) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `users` add unique `users_email_unique`(`email`);
create table `password_reset_tokens` (`email` varchar(255) not null, `token` varchar(255) not null, `created_at` timestamp null, primary key (`email`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
create table `sessions` (`id` varchar(255) not null, `user_id` bigint unsigned null, `ip_address` varchar(45) null, `user_agent` text null, `payload` longtext not null, `last_activity` int not null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `sessions` add index `sessions_user_id_index`(`user_id`);
alter table `sessions` add index `sessions_last_activity_index`(`last_activity`);

-- 0001_01_01_000001_create_cache_table
create table `cache` (`key` varchar(255) not null, `value` mediumtext not null, `expiration` bigint not null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `cache` add index `cache_expiration_index`(`expiration`);
create table `cache_locks` (`key` varchar(255) not null, `owner` varchar(255) not null, `expiration` bigint not null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `cache_locks` add index `cache_locks_expiration_index`(`expiration`);

-- 0001_01_01_000002_create_jobs_table
create table `jobs` (`id` bigint unsigned not null auto_increment primary key, `queue` varchar(255) not null, `payload` longtext not null, `attempts` smallint unsigned not null, `reserved_at` int unsigned null, `available_at` int unsigned not null, `created_at` int unsigned not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `jobs` add index `jobs_queue_index`(`queue`);
create table `job_batches` (`id` varchar(255) not null, `name` varchar(255) not null, `total_jobs` int not null, `pending_jobs` int not null, `failed_jobs` int not null, `failed_job_ids` longtext not null, `options` mediumtext null, `cancelled_at` int null, `created_at` int not null, `finished_at` int null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
create table `failed_jobs` (`id` bigint unsigned not null auto_increment primary key, `uuid` varchar(255) not null, `connection` varchar(255) not null, `queue` varchar(255) not null, `payload` longtext not null, `exception` longtext not null, `failed_at` timestamp not null default CURRENT_TIMESTAMP) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `failed_jobs` add index `failed_jobs_connection_queue_failed_at_index`(`connection`, `queue`, `failed_at`);
alter table `failed_jobs` add unique `failed_jobs_uuid_unique`(`uuid`);

-- 2024_01_01_000000_create_passkeys_table
create table `passkeys` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned not null, `name` varchar(255) not null, `credential_id` varchar(255) not null, `credential` json not null, `last_used_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `passkeys` add constraint `passkeys_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `passkeys` add index `passkeys_user_id_index`(`user_id`);
alter table `passkeys` add unique `passkeys_credential_id_unique`(`credential_id`);

-- 2025_08_14_170933_add_two_factor_columns_to_users_table
alter table `users` add `two_factor_secret` text null after `password`;
alter table `users` add `two_factor_recovery_codes` text null after `two_factor_secret`;
alter table `users` add `two_factor_confirmed_at` timestamp null after `two_factor_recovery_codes`;

-- 2026_11_26_000001_add_profile_columns_to_users_table
alter table `users` add `username` varchar(60) null after `name`;
alter table `users` add `role` varchar(20) not null default 'reader' after `password`;
alter table `users` add `phone` varchar(30) null after `email`;
alter table `users` add `bio` text null after `phone`;
alter table `users` add `avatar_path` varchar(255) null after `bio`;
alter table `users` add `legacy_wp_id` bigint unsigned null;
alter table `users` add unique `users_username_unique`(`username`);
alter table `users` add index `users_role_index`(`role`);
alter table `users` add unique `users_legacy_wp_id_unique`(`legacy_wp_id`);

-- 2026_11_26_000002_create_catalog_tables
create table `works` (`id` bigint unsigned not null auto_increment primary key, `slug` varchar(255) not null, `title` varchar(255) not null, `alternative_title` varchar(255) null, `synopsis` text null, `cover_path` varchar(255) null, `banner_path` varchar(255) null, `status` varchar(20) not null default 'ongoing', `age_rating` varchar(3) null, `is_adult` tinyint(1) not null default '0', `is_featured` tinyint(1) not null default '0', `release_year` smallint unsigned null, `published_at` timestamp null, `views_count` bigint unsigned not null default '0', `rating_avg` decimal(3, 2) not null default '0', `rating_count` int unsigned not null default '0', `last_chapter_at` timestamp null, `seo_title` varchar(255) null, `seo_description` varchar(320) null, `created_by` bigint unsigned null, `legacy_wp_id` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null, `deleted_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `works` add constraint `works_created_by_foreign` foreign key (`created_by`) references `users` (`id`) on delete set null;
alter table `works` add unique `works_slug_unique`(`slug`);
alter table `works` add index `works_status_index`(`status`);
alter table `works` add index `works_is_featured_index`(`is_featured`);
alter table `works` add index `works_release_year_index`(`release_year`);
alter table `works` add index `works_published_at_index`(`published_at`);
alter table `works` add index `works_last_chapter_at_index`(`last_chapter_at`);
alter table `works` add unique `works_legacy_wp_id_unique`(`legacy_wp_id`);
create table `creators` (`id` bigint unsigned not null auto_increment primary key, `slug` varchar(255) not null, `name` varchar(255) not null, `bio` text null, `photo_path` varchar(255) null, `links` json null, `user_id` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `creators` add constraint `creators_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete set null;
alter table `creators` add unique `creators_slug_unique`(`slug`);
alter table `creators` add unique `creators_user_id_unique`(`user_id`);
create table `creator_work` (`work_id` bigint unsigned not null, `creator_id` bigint unsigned not null, `role` varchar(20) not null, `position` tinyint unsigned not null default '0', primary key (`work_id`, `creator_id`, `role`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `creator_work` add constraint `creator_work_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `creator_work` add constraint `creator_work_creator_id_foreign` foreign key (`creator_id`) references `creators` (`id`) on delete cascade;
alter table `creator_work` add index `creator_work_creator_id_role_index`(`creator_id`, `role`);
create table `genres` (`id` bigint unsigned not null auto_increment primary key, `slug` varchar(255) not null, `name` varchar(255) not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `genres` add unique `genres_slug_unique`(`slug`);
create table `genre_work` (`genre_id` bigint unsigned not null, `work_id` bigint unsigned not null, primary key (`genre_id`, `work_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `genre_work` add constraint `genre_work_genre_id_foreign` foreign key (`genre_id`) references `genres` (`id`) on delete cascade;
alter table `genre_work` add constraint `genre_work_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `genre_work` add index `genre_work_work_id_index`(`work_id`);
create table `tags` (`id` bigint unsigned not null auto_increment primary key, `slug` varchar(255) not null, `name` varchar(255) not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `tags` add unique `tags_slug_unique`(`slug`);
create table `tag_work` (`tag_id` bigint unsigned not null, `work_id` bigint unsigned not null, primary key (`tag_id`, `work_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `tag_work` add constraint `tag_work_tag_id_foreign` foreign key (`tag_id`) references `tags` (`id`) on delete cascade;
alter table `tag_work` add constraint `tag_work_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `tag_work` add index `tag_work_work_id_index`(`work_id`);
create table `work_links` (`id` bigint unsigned not null auto_increment primary key, `work_id` bigint unsigned not null, `label` varchar(60) not null, `url` varchar(2048) not null, `position` tinyint unsigned not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `work_links` add constraint `work_links_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;

-- 2026_11_26_000003_create_reading_tables
create table `chapters` (`id` bigint unsigned not null auto_increment primary key, `work_id` bigint unsigned not null, `slug` varchar(255) not null, `number` varchar(20) null, `title` varchar(255) null, `volume` varchar(20) null, `position` int unsigned not null default '0', `warning` text null, `published_at` timestamp null, `views_count` bigint unsigned not null default '0', `legacy_wp_id` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `chapters` add constraint `chapters_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `chapters` add unique `chapters_work_id_slug_unique`(`work_id`, `slug`);
alter table `chapters` add index `chapters_work_id_position_index`(`work_id`, `position`);
alter table `chapters` add index `chapters_published_at_index`(`published_at`);
alter table `chapters` add unique `chapters_legacy_wp_id_unique`(`legacy_wp_id`);
create table `chapter_pages` (`id` bigint unsigned not null auto_increment primary key, `chapter_id` bigint unsigned not null, `position` smallint unsigned not null, `path` varchar(255) not null, `width` smallint unsigned null, `height` smallint unsigned null, `size_bytes` int unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `chapter_pages` add constraint `chapter_pages_chapter_id_foreign` foreign key (`chapter_id`) references `chapters` (`id`) on delete cascade;
alter table `chapter_pages` add unique `chapter_pages_chapter_id_position_unique`(`chapter_id`, `position`);
create table `reading_progress` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned not null, `work_id` bigint unsigned not null, `chapter_id` bigint unsigned null, `page` smallint unsigned null, `read_at` timestamp not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `reading_progress` add constraint `reading_progress_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `reading_progress` add constraint `reading_progress_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `reading_progress` add constraint `reading_progress_chapter_id_foreign` foreign key (`chapter_id`) references `chapters` (`id`) on delete set null;
alter table `reading_progress` add unique `reading_progress_user_id_work_id_unique`(`user_id`, `work_id`);
alter table `reading_progress` add index `reading_progress_user_id_read_at_index`(`user_id`, `read_at`);
create table `favorites` (`user_id` bigint unsigned not null, `work_id` bigint unsigned not null, `created_at` timestamp null, primary key (`user_id`, `work_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `favorites` add constraint `favorites_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `favorites` add constraint `favorites_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `favorites` add index `favorites_work_id_index`(`work_id`);

-- 2026_11_26_000004_create_community_tables
create table `comments` (`id` bigint unsigned not null auto_increment primary key, `commentable_type` varchar(255) not null, `commentable_id` bigint unsigned not null, `user_id` bigint unsigned null, `parent_id` bigint unsigned null, `author_name` varchar(100) null, `author_email` varchar(255) null, `body` text not null, `status` varchar(20) not null default 'pending', `ip_hash` char(64) null, `legacy_wp_id` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null, `deleted_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `comments` add index `comments_commentable_type_commentable_id_index`(`commentable_type`, `commentable_id`);
alter table `comments` add constraint `comments_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete set null;
alter table `comments` add constraint `comments_parent_id_foreign` foreign key (`parent_id`) references `comments` (`id`) on delete cascade;
alter table `comments` add index `comments_status_index`(`status`);
alter table `comments` add unique `comments_legacy_wp_id_unique`(`legacy_wp_id`);
create table `ratings` (`id` bigint unsigned not null auto_increment primary key, `work_id` bigint unsigned not null, `user_id` bigint unsigned null, `ip_hash` char(64) null, `score` tinyint unsigned not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `ratings` add constraint `ratings_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `ratings` add constraint `ratings_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `ratings` add unique `ratings_work_id_user_id_unique`(`work_id`, `user_id`);
alter table `ratings` add unique `ratings_work_id_ip_hash_unique`(`work_id`, `ip_hash`);

-- 2026_11_26_000005_create_site_tables
create table `pages` (`id` bigint unsigned not null auto_increment primary key, `slug` varchar(255) not null, `title` varchar(255) not null, `body` longtext null, `published_at` timestamp null, `seo_title` varchar(255) null, `seo_description` varchar(320) null, `legacy_wp_id` bigint unsigned null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `pages` add unique `pages_slug_unique`(`slug`);
alter table `pages` add unique `pages_legacy_wp_id_unique`(`legacy_wp_id`);
create table `redirects` (`id` bigint unsigned not null auto_increment primary key, `from_path` varchar(512) not null, `to_path` varchar(512) not null, `status_code` smallint unsigned not null default '301', `hits` int unsigned not null default '0', `last_hit_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `redirects` add unique `redirects_from_path_unique`(`from_path`);

-- 2026_11_27_000001_add_curation_and_multiple_roles
create table `role_user` (`user_id` bigint unsigned not null, `role` varchar(20) not null, `granted_by` bigint unsigned null, `created_at` timestamp null, primary key (`user_id`, `role`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `role_user` add constraint `role_user_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `role_user` add constraint `role_user_granted_by_foreign` foreign key (`granted_by`) references `users` (`id`) on delete set null;
alter table `role_user` add index `role_user_role_index`(`role`);
alter table `users` drop index `users_role_index`;
alter table `users` drop `role`;
create table `author_applications` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned not null, `message` text not null, `portfolio_url` varchar(2048) null, `status` varchar(20) not null default 'pending', `reviewed_by` bigint unsigned null, `reviewed_at` timestamp null, `review_notes` text null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `author_applications` add constraint `author_applications_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `author_applications` add constraint `author_applications_reviewed_by_foreign` foreign key (`reviewed_by`) references `users` (`id`) on delete set null;
alter table `author_applications` add index `author_applications_status_index`(`status`);
alter table `works` add `review_status` varchar(20) not null default 'draft';
alter table `works` add `submitted_at` timestamp null;
alter table `works` add `reviewed_by` bigint unsigned null;
alter table `works` add constraint `works_reviewed_by_foreign` foreign key (`reviewed_by`) references `users` (`id`) on delete set null;
alter table `works` add `reviewed_at` timestamp null;
alter table `works` add `review_notes` text null;
alter table `works` add index `works_review_status_index`(`review_status`);
update `works` set `review_status` = 'approved', `reviewed_at` = coalesce(published_at, created_at) where `legacy_wp_id` is not null;
alter table `chapters` add `review_status` varchar(20) not null default 'draft';
alter table `chapters` add `submitted_at` timestamp null;
alter table `chapters` add `reviewed_by` bigint unsigned null;
alter table `chapters` add constraint `chapters_reviewed_by_foreign` foreign key (`reviewed_by`) references `users` (`id`) on delete set null;
alter table `chapters` add `reviewed_at` timestamp null;
alter table `chapters` add `review_notes` text null;
alter table `chapters` add index `chapters_review_status_index`(`review_status`);
update `chapters` set `review_status` = 'approved', `reviewed_at` = coalesce(published_at, created_at) where `legacy_wp_id` is not null;
alter table `chapters` add `created_by` bigint unsigned null after `work_id`;
alter table `chapters` add constraint `chapters_created_by_foreign` foreign key (`created_by`) references `users` (`id`) on delete set null;
create table `work_revisions` (`id` bigint unsigned not null auto_increment primary key, `work_id` bigint unsigned not null, `submitted_by` bigint unsigned null, `changes` json not null, `status` varchar(20) not null default 'pending', `reviewed_by` bigint unsigned null, `reviewed_at` timestamp null, `review_notes` text null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `work_revisions` add constraint `work_revisions_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `work_revisions` add constraint `work_revisions_submitted_by_foreign` foreign key (`submitted_by`) references `users` (`id`) on delete set null;
alter table `work_revisions` add constraint `work_revisions_reviewed_by_foreign` foreign key (`reviewed_by`) references `users` (`id`) on delete set null;
alter table `work_revisions` add index `work_revisions_work_id_status_index`(`work_id`, `status`);
alter table `work_revisions` add index `work_revisions_status_index`(`status`);

-- 2026_11_27_000002_create_contact_messages_table
create table `contact_messages` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned null, `name` varchar(120) not null, `email` varchar(255) not null, `message` text not null, `ip_hash` char(64) null, `read_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `contact_messages` add constraint `contact_messages_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete set null;
alter table `contact_messages` add index `contact_messages_ip_hash_index`(`ip_hash`);
alter table `contact_messages` add index `contact_messages_read_at_index`(`read_at`);

-- 2026_11_28_000001_add_catalog_metadata_to_works
create table `styles` (`id` bigint unsigned not null auto_increment primary key, `slug` varchar(255) not null, `name` varchar(255) not null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `styles` add unique `styles_slug_unique`(`slug`);
alter table `styles` add unique `styles_name_unique`(`name`);
insert into `styles` (`created_at`, `name`, `slug`, `updated_at`) values ('2026-12-01 21:50:23', 'HQ', 'hq', '2026-12-01 21:50:23'), ('2026-12-01 21:50:23', 'Mangá', 'manga', '2026-12-01 21:50:23'), ('2026-12-01 21:50:23', 'Tirinha', 'tirinha', '2026-12-01 21:50:23'), ('2026-12-01 21:50:23', 'Webtoon', 'webtoon', '2026-12-01 21:50:23');
alter table `works` add `style_id` bigint unsigned null after `status`;
alter table `works` add constraint `works_style_id_foreign` foreign key (`style_id`) references `styles` (`id`) on delete set null;
alter table `works` add `licensing` varchar(20) null after `style_id`;
alter table `works` add `age_rating_reason` varchar(500) null after `age_rating`;
alter table `works` add `is_kids` tinyint(1) not null default '0' after `age_rating_reason`;
alter table `works` add index `works_licensing_index`(`licensing`);
alter table `works` add index `works_is_kids_index`(`is_kids`);

-- 2026_11_28_000002_add_affiliation_to_creators
alter table `creators` add `affiliation` varchar(100) null after `bio`;

-- 2026_11_28_000003_create_chapter_daily_reads_table
create table `chapter_daily_reads` (`chapter_id` bigint unsigned not null, `work_id` bigint unsigned not null, `day` date not null, `read_count` int unsigned not null default '0', primary key (`chapter_id`, `day`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `chapter_daily_reads` add constraint `chapter_daily_reads_chapter_id_foreign` foreign key (`chapter_id`) references `chapters` (`id`) on delete cascade;
alter table `chapter_daily_reads` add constraint `chapter_daily_reads_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `chapter_daily_reads` add index `chapter_daily_reads_day_work_id_index`(`day`, `work_id`);

-- 2026_11_28_000004_create_comment_reports_table
create table `comment_reports` (`id` bigint unsigned not null auto_increment primary key, `comment_id` bigint unsigned not null, `user_id` bigint unsigned not null, `reason` varchar(20) not null, `details` varchar(500) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `comment_reports` add constraint `comment_reports_comment_id_foreign` foreign key (`comment_id`) references `comments` (`id`) on delete cascade;
alter table `comment_reports` add constraint `comment_reports_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `comment_reports` add unique `comment_reports_comment_id_user_id_unique`(`comment_id`, `user_id`);

-- 2026_11_30_000001_create_pollen_tables
create table `wallet_entries` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned null, `creator_id` bigint unsigned null, `currency` varchar(10) not null default 'pollen', `amount` int not null, `reason` varchar(30) not null, `actor_id` bigint unsigned null, `work_id` bigint unsigned null, `subject_type` varchar(255) null, `subject_id` bigint unsigned null, `idempotency_key` varchar(191) not null, `reversed_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `wallet_entries` add constraint `wallet_entries_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `wallet_entries` add constraint `wallet_entries_creator_id_foreign` foreign key (`creator_id`) references `creators` (`id`) on delete cascade;
alter table `wallet_entries` add constraint `wallet_entries_actor_id_foreign` foreign key (`actor_id`) references `users` (`id`) on delete set null;
alter table `wallet_entries` add constraint `wallet_entries_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete set null;
alter table `wallet_entries` add index `wallet_entries_subject_type_subject_id_index`(`subject_type`, `subject_id`);
alter table `wallet_entries` add index `wallet_entries_user_id_created_at_index`(`user_id`, `created_at`);
alter table `wallet_entries` add index `wallet_entries_actor_id_reason_created_at_index`(`actor_id`, `reason`, `created_at`);
alter table `wallet_entries` add unique `wallet_entries_idempotency_key_unique`(`idempotency_key`);
alter table `users` add `pollen_balance` int not null default '0' after `avatar_path`;
alter table `users` add `share_code` varchar(16) null after `pollen_balance`;
alter table `users` add unique `users_share_code_unique`(`share_code`);
alter table `creators` add `pollen_reserved` int not null default '0' after `links`;
create table `chapter_likes` (`user_id` bigint unsigned not null, `chapter_id` bigint unsigned not null, `created_at` timestamp null, primary key (`user_id`, `chapter_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `chapter_likes` add constraint `chapter_likes_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `chapter_likes` add constraint `chapter_likes_chapter_id_foreign` foreign key (`chapter_id`) references `chapters` (`id`) on delete cascade;
alter table `chapter_likes` add index `chapter_likes_chapter_id_index`(`chapter_id`);

-- 2026_11_30_000002_create_authorship_claims_table
create table `authorship_claims` (`id` bigint unsigned not null auto_increment primary key, `user_id` bigint unsigned not null, `creator_id` bigint unsigned not null, `message` text not null, `evidence_urls` json not null, `status` varchar(20) not null default 'pending', `reviewed_by` bigint unsigned null, `reviewed_at` timestamp null, `review_notes` text null, `pollen_transferred` int unsigned not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `authorship_claims` add constraint `authorship_claims_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `authorship_claims` add constraint `authorship_claims_creator_id_foreign` foreign key (`creator_id`) references `creators` (`id`) on delete cascade;
alter table `authorship_claims` add constraint `authorship_claims_reviewed_by_foreign` foreign key (`reviewed_by`) references `users` (`id`) on delete set null;
alter table `authorship_claims` add index `authorship_claims_creator_id_status_index`(`creator_id`, `status`);
alter table `authorship_claims` add index `authorship_claims_status_index`(`status`);

-- 2026_12_01_000001_add_birth_date_and_review_flags
alter table `users` add `birth_date` date null after `bio`;
alter table `users` add `recommendations_enabled` tinyint(1) not null default '1' after `birth_date`;
alter table `chapters` add `review_flag` varchar(500) null after `review_notes`;
update `works` set `licensing` = 'licensed', `age_rating` = 'L' where `slug` in ('a-bruxinha-lu', 'caica-a-curica', 'nullun');

-- 2026_12_01_000002_create_user_chapter_reads_table
create table `user_chapter_reads` (`user_id` bigint unsigned not null, `chapter_id` bigint unsigned not null, `work_id` bigint unsigned not null, `read_at` timestamp null, primary key (`user_id`, `chapter_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `user_chapter_reads` add constraint `user_chapter_reads_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `user_chapter_reads` add constraint `user_chapter_reads_chapter_id_foreign` foreign key (`chapter_id`) references `chapters` (`id`) on delete cascade;
alter table `user_chapter_reads` add constraint `user_chapter_reads_work_id_foreign` foreign key (`work_id`) references `works` (`id`) on delete cascade;
alter table `user_chapter_reads` add index `user_chapter_reads_user_id_work_id_index`(`user_id`, `work_id`);

-- 2026_12_01_000003_expand_author_applications
alter table `author_applications` modify `message` text null;
alter table `author_applications` add `artistic_name` varchar(255) null after `user_id`;
alter table `author_applications` add `work_title` varchar(255) null after `artistic_name`;
alter table `author_applications` add `age_at_submission` tinyint unsigned null after `work_title`;
alter table `author_applications` add `is_minor` tinyint(1) not null default '0' after `age_at_submission`;
alter table `author_applications` add `incomplete_story` tinyint(1) not null default '0' after `is_minor`;
alter table `author_applications` add `work_file_path` varchar(255) null after `portfolio_url`;
alter table `author_applications` add `work_url` varchar(2048) null after `work_file_path`;
alter table `author_applications` add `answers` json null after `work_url`;
alter table `author_applications` add `rejection_reasons` json null after `review_notes`;
alter table `author_applications` add `guardian_authorized_at` timestamp null after `rejection_reasons`;

-- 2026_12_02_000001_add_google_id_to_users
alter table `users` add `google_id` varchar(255) null after `email_verified_at`;
alter table `users` add unique `users_google_id_unique`(`google_id`);

-- 2026_12_02_000002_add_deletion_requested_at_to_users
alter table `users` add `deletion_requested_at` timestamp null after `remember_token`;
alter table `users` add index `users_deletion_requested_at_index`(`deletion_requested_at`);

-- 2026_12_02_000003_add_has_password_to_users
alter table `users` add `has_password` tinyint(1) not null default '1' after `password`;

-- 2026_12_02_000005_clean_legacy_usernames

-- Controle de migrations do Laravel
create table `migrations` (`id` int unsigned not null auto_increment primary key, `migration` varchar(255) not null, `batch` int not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
insert into `migrations` (`migration`, `batch`) values ('0001_01_01_000000_create_users_table', 1),
  ('0001_01_01_000001_create_cache_table', 1),
  ('0001_01_01_000002_create_jobs_table', 1),
  ('2024_01_01_000000_create_passkeys_table', 1),
  ('2025_08_14_170933_add_two_factor_columns_to_users_table', 1),
  ('2026_11_26_000001_add_profile_columns_to_users_table', 1),
  ('2026_11_26_000002_create_catalog_tables', 1),
  ('2026_11_26_000003_create_reading_tables', 1),
  ('2026_11_26_000004_create_community_tables', 1),
  ('2026_11_26_000005_create_site_tables', 1),
  ('2026_11_27_000001_add_curation_and_multiple_roles', 1),
  ('2026_11_27_000002_create_contact_messages_table', 1),
  ('2026_11_28_000001_add_catalog_metadata_to_works', 1),
  ('2026_11_28_000002_add_affiliation_to_creators', 1),
  ('2026_11_28_000003_create_chapter_daily_reads_table', 1),
  ('2026_11_28_000004_create_comment_reports_table', 1),
  ('2026_11_30_000001_create_pollen_tables', 1),
  ('2026_11_30_000002_create_authorship_claims_table', 1),
  ('2026_12_01_000001_add_birth_date_and_review_flags', 1),
  ('2026_12_01_000002_create_user_chapter_reads_table', 1),
  ('2026_12_01_000003_expand_author_applications', 1),
  ('2026_12_02_000001_add_google_id_to_users', 1),
  ('2026_12_02_000002_add_deletion_requested_at_to_users', 1),
  ('2026_12_02_000003_add_has_password_to_users', 1),
  ('2026_12_02_000005_clean_legacy_usernames', 1);

SET FOREIGN_KEY_CHECKS = 1;
