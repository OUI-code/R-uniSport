create table compte( 
    id int auto_increment primary key,
    nomUtilisateur varchar(250) not null unique,
    hashMotDePasse varchar(255) not null,
    role enum('admin', 'club') not null,
    clubNom varchar(100)
    )character set utf8mb4;

create table compteJournal(
    id int auto_increment primary key,
    date datetime not null default current_timestamp,
    identifiant varchar(250) not null,
    ip varchar(40) not null,
    resultat enum('reussite', 'echec') not null
) character set utf8mb4;

insert into compte(nomUtilisateur, hashMotDePasse, role, clubNom) values('admin', '$2y$10$p2lstKA1OLvScsHiw7hBfuZ8xrXXThCtadRhIoMnjLNI.q3kM2IyC', 'admin', null); -- lucas974
insert into compte(nomUtilisateur, hashMotDePasse, role, clubNom) values('club', '$2y$10$TUEDsJWdYyMVJwn2rM/VKOr9MRfHduXUaZr3CZ1v858hxMELVzD6m', 'club', 'Club de Tennis'); -- romain974
insert into compte(nomUtilisateur, hashMotDePasse, role, clubNom) values('club2', '$2y$10$OmFouGoE0dSLEhYJ12AhjeBZZIVqwh0ifl8B1qtzpfBaMuZ0gFsya', 'club', 'Club de Natation'); -- hugo974