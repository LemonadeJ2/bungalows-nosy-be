INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES (1, 'Test cumul', 'test@exemple.mg', '2027-12-24', '2027-12-28', 2, 0, 'CONFIRMEE', 0, 0, 0, '2026-12-18');

DELETE FROM reservation WHERE email = 'test@exemple.mg';