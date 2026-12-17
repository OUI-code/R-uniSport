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
