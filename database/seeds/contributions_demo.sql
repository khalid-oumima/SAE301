-- Contributions d'exemple pour tester la modération (A2), d'après le wireframe :
-- l'admin valide le commentaire de Michel et le dessin de la classe, et refuse un message hors sujet.
-- À importer dans la base sae301 : les contributions arrivent « en_attente ».
-- Le dessin de la classe utilise une image du site en attendant l'envoi d'images (image_path).

INSERT INTO contribution (user_id, pseudo, lieu_id, etape_id, title, content, type, status, image_path, author_certified, created_at) VALUES
(NULL, 'Michel', 3, 7, 'Le pont japonais au printemps', 'Je suis venu avec mes petits-enfants : le pont japonais couvert de glycines est encore plus beau que sur les tableaux de Monet.', 'commentaire', 'en_attente', NULL, 0, '2026-12-17 14:20:00'),
(NULL, 'Classe de CM2 de Vernon', 3, 8, 'Notre bassin aux nymphéas', 'Dessin à la gouache réalisé par la classe après la visite.', 'photo', 'en_attente', 'assets/img/oeuvres/nympheas.webp', 0, '2026-12-17 16:05:00'),
(NULL, 'Kévin', 1, 1, 'Vends mes baskets', 'Je vends mes baskets neuves, contactez-moi vite sur mon profil !', 'commentaire', 'en_attente', NULL, 0, '2026-12-18 09:40:00'),
(NULL, 'Sophie', 2, 4, 'La grande allée en été', 'Les capucines recouvrent toute l''allée : une explosion de couleurs, exactement comme Monet le voulait.', 'commentaire', 'en_attente', NULL, 0, '2026-12-18 10:15:00');
