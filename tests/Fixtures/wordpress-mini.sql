-- Dump fictício no formato do phpMyAdmin, só para testes (nenhum dado real).

INSERT INTO `wp_users` (`ID`, `user_login`, `user_pass`, `user_nicename`, `user_email`, `user_url`, `user_registered`, `user_activation_key`, `user_status`, `display_name`) VALUES
(1, 'admin@example.com', '$wp$2y$10$abcdefghijklmnopqrstuuJ1N0qLz2HgU0m0p3yQ8b8f0bQk9bZ8m', 'admin', 'Admin@Example.com', '', '2025-08-13 19:07:24', '', 0, 'Editora Teste'),
(2, 'leitora', '$wp$2y$10$abcdefghijklmnopqrstuuJ1N0qLz2HgU0m0p3yQ8b8f0bQk9bZ8m', 'leitora', 'leitora@example.com', '', '2025-09-01 10:00:00', '', 0, 'Leitora');

INSERT INTO `wp_usermeta` (`umeta_id`, `user_id`, `meta_key`, `meta_value`) VALUES
(1, 1, 'wp_capabilities', 'a:1:{s:13:\"administrator\";b:1;}'),
(2, 2, 'wp_capabilities', 'a:1:{s:10:\"subscriber\";b:1;}'),
(3, 2, 'user_phonenumber', '11999990000'),
(4, 2, '_wp_manga_history', 'a:1:{i:0;a:5:{s:2:\"id\";s:3:\"100\";s:1:\"c\";s:2:\"11\";s:1:\"p\";s:1:\"3\";s:1:\"i\";s:1:\"0\";s:1:\"t\";i:1767225600;}}');

INSERT INTO `wp_terms` (`term_id`, `name`, `slug`, `term_group`) VALUES
(10, 'comédia', 'comedia', 0),
(20, 'Ana Autora', 'ana-autora', 0),
(21, 'Ana Autora', 'ana-autora-2', 0),
(22, 'Beto Desenhista', 'beto-desenhista', 0),
(30, '2025', '2025', 0);

INSERT INTO `wp_term_taxonomy` (`term_taxonomy_id`, `term_id`, `taxonomy`, `description`, `parent`, `count`) VALUES
(110, 10, 'wp-manga-genre', '', 0, 1),
(120, 20, 'wp-manga-author', '', 0, 1),
(121, 21, 'wp-manga-artist', '', 0, 1),
(122, 22, 'wp-manga-artist', '', 0, 1),
(130, 30, 'wp-manga-release', '', 0, 1);

INSERT INTO `wp_term_relationships` (`object_id`, `term_taxonomy_id`, `term_order`) VALUES
(100, 110, 0), (100, 120, 0), (100, 121, 0), (100, 122, 0), (100, 130, 0);

INSERT INTO `wp_posts` (`ID`, `post_author`, `post_date`, `post_date_gmt`, `post_content`, `post_title`, `post_excerpt`, `post_status`, `comment_status`, `ping_status`, `post_password`, `post_name`, `to_ping`, `pinged`, `post_modified`, `post_modified_gmt`, `post_content_filtered`, `post_parent`, `guid`, `menu_order`, `post_type`, `post_mime_type`, `comment_count`) VALUES
(100, 1, '2025-08-14 10:00:00', '2025-08-14 13:00:00', '<p>Uma história <strong>engraçada</strong>.</p><p>Segundo parágrafo.</p>', 'Obra de Teste', '', 'publish', 'open', 'closed', '', 'obra-de-teste', '', '', '2025-08-15 10:00:00', '2025-08-15 13:00:00', '', 0, '', 0, 'wp-manga', '', 2),
(101, 1, '2025-08-14 10:00:00', '2025-08-14 13:00:00', '', 'capa', '', 'inherit', 'open', 'closed', '', 'capa', '', '', '2025-08-14 10:00:00', '2025-08-14 13:00:00', '', 100, '', 0, 'attachment', 'image/png', 0),
(200, 1, '2025-08-14 10:00:00', '2025-08-14 13:00:00', '<h2>Quem somos</h2>', 'Sobre a Yppy', '', 'publish', 'closed', 'closed', '', 'sobre', '', '', '2025-08-14 10:00:00', '2025-08-14 13:00:00', '', 0, '', 0, 'page', '', 0),
(201, 1, '2025-08-14 10:00:00', '2025-08-14 13:00:00', '[login]', 'Login', '', 'publish', 'closed', 'closed', '', 'login', '', '', '2025-08-14 10:00:00', '2025-08-14 13:00:00', '', 0, '', 0, 'page', '', 0);

INSERT INTO `wp_postmeta` (`meta_id`, `post_id`, `meta_key`, `meta_value`) VALUES
(1, 100, '_thumbnail_id', '101'),
(2, 101, '_wp_attached_file', '2025/08/capa.png'),
(3, 100, '_wp_manga_status', 'end'),
(4, 100, '_wp_manga_views', '1234'),
(5, 100, '_manga_reviews', 'a:3:{i:2;d:4;s:11:\"203.0.113.9\";d:5;s:11:\"203.0.113.7\";d:3;}'),
(6, 100, '_aioseo_title', '#post_title #separator_sa #site_title');

INSERT INTO `wp_manga_chapters` (`chapter_id`, `post_id`, `volume_id`, `chapter_name`, `chapter_name_extend`, `chapter_slug`, `storage_in_use`, `date`, `date_gmt`, `chapter_index`, `chapter_seo`, `chapter_warning`, `chapter_status`, `chapter_metas`, `views`) VALUES
(12, 100, 0, 'Capítulo 2', 'O retorno', 'capitulo-2', 'local', '2025-08-20 10:00:00', '2025-08-20 13:00:00', 0, NULL, NULL, 0, '', 5),
(11, 100, 0, 'Capítulo 1', '', 'capitulo-1', 'local', '2025-08-14 10:00:00', '2025-08-14 13:00:00', 0, NULL, 'Contém violência', 0, '', 9);

INSERT INTO `wp_manga_chapters_data` (`data_id`, `chapter_id`, `storage`, `data`) VALUES
(1, 11, 'local', '{\"2\":{\"src\":\"\\/aaa\\/02.png\",\"mime\":\"image\\/png\"},\"1\":{\"src\":\"\\/aaa\\/01.png\",\"mime\":\"image\\/png\"}}'),
(2, 12, 'local', '{\"1\":{\"src\":\"\\/bbb\\/01.png\",\"mime\":\"image\\/png\"}}'),
(3, 999, 'local', '{\"1\":{\"src\":\"\\/orfao\\/01.png\"}}');

INSERT INTO `wp_comments` (`comment_ID`, `comment_post_ID`, `comment_author`, `comment_author_email`, `comment_author_url`, `comment_author_IP`, `comment_date`, `comment_date_gmt`, `comment_content`, `comment_karma`, `comment_approved`, `comment_agent`, `comment_type`, `comment_parent`, `user_id`) VALUES
(1, 100, 'Visitante', 'visitante@example.com', '', '198.51.100.1', '2025-08-21 10:00:00', '2025-08-21 13:00:00', 'Adorei!', 0, '1', '', 'comment', 0, 0),
(2, 100, 'Leitora', 'leitora@example.com', '', '198.51.100.2', '2025-08-21 11:00:00', '2025-08-21 14:00:00', 'Eu também', 0, '1', '', 'comment', 1, 2),
(3, 100, 'Spammer', 'spam@example.com', '', '198.51.100.3', '2025-08-21 12:00:00', '2025-08-21 15:00:00', 'compre já', 0, 'spam', '', 'comment', 0, 0);

INSERT INTO `wp_commentmeta` (`meta_id`, `comment_id`, `meta_key`, `meta_value`) VALUES
(1, 2, 'chapter_id', '11');

INSERT INTO `wp_redirection_items` (`id`, `url`, `match_url`, `match_data`, `regex`, `position`, `last_count`, `last_access`, `group_id`, `status`, `action_type`, `action_code`, `action_data`, `match_type`, `title`) VALUES
(1, '/pagina-velha/', '/pagina-velha', NULL, 0, 0, 0, '1970-01-01 00:00:00', 1, 'enabled', 'url', 301, '/pagina-nova/', 'url', '');
