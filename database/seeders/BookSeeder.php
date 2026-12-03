<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'title' => "Cercle d'influence",
                'pages' => 144,
                'price' => 12,
                'status' => 'epuise',
                'synopsis' => "Vingt-cinq ans après une soirée mondaine aux secrets gardés, Marc Odrieux, intermédiaire entre politique, magistrature et audiovisuel, est retrouvé mort. Le suicide présumé devient mort suspecte.\n\nUn cercle se resserre : Laurent Delmoy, député de l'entre-deux ; Hélène Vassily, magistrate qui classe plutôt qu'elle ne détruit ; Thomas Renaud, journaliste méfiant ; Clara Valine, actrice dont le silence pèse plus que le succès.\n\nUn disque dur, une photo de 1999 : chacun détient une vérité qu'il coûterait cher de révéler.\n\nThriller politique choral sur le prix de s'affranchir du pouvoir.",
            ],
            [
                'title' => 'Le regard du vide',
                'pages' => 216,
                'price' => 18,
                'status' => 'disponible',
                'synopsis' => "César visé par un regard avant sa chute, Andrews sur le Titanic, Einstein à Princeton : à travers l'histoire, certains ont senti une attention invisible se poser sur eux. Thomas Vernet, professeur de physique, connaît cette sensation depuis toujours et refuse d'y croire.\n\nJusqu'à sa rencontre avec Léa, chercheuse, et la découverte des travaux méconnus sur la scopesthésie. Avec Oscar et Viktor, ils montent un protocole pour tester l'irrationnel — au risque de perdre pied entre rigueur et vertige.\n\nUn roman sur la perception et ce qui nous relie sans le voir.",
            ],
            [
                'title' => "Galette Saucisse, je t'aime !",
                'pages' => 194,
                'price' => 15,
                'status' => 'a_paraitre',
                'synopsis' => "10 mai 2026, Roazhon Park. Rennes reçoit le Paris FC. Manu allume son grill, vingt-deux ans qu'il tient le même stand. Brice Samba regarde ses mains dans le vestiaire vide. Michel emmène Théo, huit ans, voir son premier grand match.\n\nAutour du stade et dans les tribunes, une galerie de supporters, joueurs et vendeurs vit les quatre-vingt-dix minutes comme un rite. Buts, doutes, VAR, odeur de graisse chaude : le temps d'un dimanche, vingt-neuf mille personnes ne font plus qu'un.\n\nRoman choral, vrai comme un abonnement, sur le football populaire et la Bretagne.",
            ],
            [
                'title' => 'Loire',
                'pages' => 202,
                'price' => 18,
                'status' => 'disponible',
                'stock' => 18,
                'synopsis' => "Du Gerbier-de-Jonc à l'estuaire de Saint-Nazaire, la Loire descend, et avec elle des vies qui se croisent sur ses rives. Marguerite, près de la source, veille sur une lettre qu'elle n'ose pas envoyer. Plus loin, Orléans, Chambord, Tours, Nantes : des hommes et des femmes vivent, aiment, se perdent au fil du courant, jusqu'à Théo, Noé et Camille, réunis à l'embouchure.\n\nRoman choral et géographique porté par la voix même du fleuve, Loire raconte ce qui persiste sous les noms qui changent — l'eau ne meurt pas, elle continue.",
            ],
            [
                'title' => "Le chef-d'œuvre de Beau",
                'pages' => 262,
                'price' => 20,
                'status' => 'disponible',
                'synopsis' => "Beau est un jardinier bowerbird perfectionniste. Son bower — allée de brindilles, galerie de trésors bleus — est presque parfait, mais son rival César séduit autrement, et une catastrophe s'apprête à tout détruire.\n\nPour reconstruire son chef-d'œuvre et séduire Perle, Beau part en expédition, croise Krak le corbeau collectionneur, et découvre, brindille après brindille, qu'un chef-d'œuvre inachevé vaut peut-être mieux qu'une perfection atteinte.\n\nFable animalière pleine d'humour sur l'art, l'obsession et l'imperfection qui rend vivant.",
            ],
            [
                'title' => 'Vzduch',
                'pages' => 116,
                'price' => 12,
                'status' => 'disponible',
                'stock' => 9,
                'synopsis' => "Bals de village et salles de fêtes : voilà le monde d'un accordéoniste, treize kilos et demi sur les épaules, méprisé par un professeur de conservatoire qui trouve que son instrument n'a pas de littérature.\n\nPuis vient une rencontre avec un orchestre philharmonique. Face à lui, Brissac, premier violon et distant, découvre dans le soufflet et les cent basses une résistance qu'il ne connaissait pas. Entre répétitions tendues et silences suspendus, une tension discrète s'installe — jamais dite, toujours jouée.\n\nUn roman sur la dignité d'un instrument méprisé, et sur ce qui se dit sans un mot.",
            ],
            [
                'title' => 'Persée ne bouge pas',
                'pages' => 136,
                'price' => 12,
                'status' => 'disponible',
                'synopsis' => "Il y a d'abord le noir, puis la fissure, puis la lumière. Persée découvre le monde depuis un unique point de vue, immobile, et n'en bougera jamais. Autour de lui : le Diluvien, le Patchouli, le Sphinx — des présences qu'il observe, saison après saison.\n\nPersée ne bouge pas est un roman à la première personne, tendre et malicieux, sur une vie entière vécue à la même place — et sur tout ce qu'on peut voir, comprendre et aimer sans jamais avoir à se déplacer.",
            ],
            [
                'title' => 'Huit rondes',
                'pages' => 266,
                'price' => 20,
                'status' => 'disponible',
                'synopsis' => "Quatre jours, huit rondes, un centre de vacances breton face à la mer : le Championnat de France de go rassemble aux Embruns, près de Saint-Malo, quelques dizaines de joueurs venus jouer, se mesurer et se retrouver. Michel organise tout depuis des mois. Kilian, Camille, Théo, Léa et d'autres traversent ces journées de pierres noires et blanches, de tesuji inattendus et d'amitiés qui se nouent entre deux parties.\n\nRoman choral, tendre et précis, Huit rondes raconte ce que le go révèle de ceux qui le jouent — un hommage vécu à une communauté silencieuse et passionnée.",
            ],
            [
                'title' => 'Dossier Nova-7',
                'pages' => 428,
                'price' => 25,
                'status' => 'disponible',
                'is_new' => true,
                'synopsis' => "Une colonie en pleine terraformation, des rapports mensuels qui se dégradent, et une ressource jamais déclarée : un simple tiret dans un dossier officiel. L'enquêteur Edan Ryle embarque pour Nova-7 avec une seule consigne de son capitaine — fais gaffe.\n\nCe qu'il découvre dépasse la fraude administrative : le projet Mnémos et sa Mémoire Vivante, une plante capable de bien plus que ce que l'Autorité des Lois Universelles a jamais admis. D'Elysion aux forêts du Nord, Edan remonte un fil qui touche à sa propre histoire.\n\nPolar de science-fiction à trente chapitres, mené comme un compte à rebours.",
            ],
            [
                'title' => 'Vive la France !',
                'pages' => 252,
                'price' => 20,
                'status' => 'disponible',
                'is_new' => true,
                'synopsis' => "La France ne se résume pas. C'est une accumulation de lieux précis, de gestes transmis, de paysages qui façonnent des caractères : le sel de Guérande, le basalte d'Auvergne, Jaurès né à Castres. Ce livre traverse les vingt-deux régions historiques, de la Bretagne au Pacifique. Il ne les inventorie pas, il les écoute : chaque territoire a son verbe, sa façon d'être au monde. Ce n'est pas un livre d'histoire, ni un guide, c'est une traversée. Certaines choses ne s'expliquent pas : elles se vivent, elles se chantent. Elles s'appellent la France.",
            ],
            [
                'title' => "L'armée des mouches",
                'pages' => 460,
                'price' => 25,
                'status' => 'disponible',
                'is_new' => true,
                'synopsis' => "Dans un futur proche, la guerre russo-ukrainienne bascule quand une jeune ingénieure, Katya Moroz, met au point une arme d'un genre nouveau : un essaim de drones capable de neutraliser sans tuer. Encadrée par le colonel Kravets, cette technologie change le cours du conflit.\n\nÀ Bruxelles, une juriste tente de la qualifier légalement ; à Moscou, un conseiller du Kremlin voit sa doctrine militaire s'effondrer. Mais le succès grise Kyïv, et l'escalade guette : jusqu'où peut-on déléguer le pouvoir de faire la guerre ?",
            ],
            [
                'title' => 'Sous les poutres du sanctuaire',
                'pages' => 220,
                'price' => 18,
                'status' => 'disponible',
                'is_new' => true,
                'synopsis' => "Épuisé par le Palais Bourbon, le député Nicolas Dourty trouve refuge auprès de Camille, une séduisante patronne de bar. Entre promenades nocturnes et passion sous les toits, l'illusion est parfaite. Mais des questions ciblées sur son rapport confidentiel de défense éveillent ses doutes, jusqu'à la disparition soudaine de Camille, qui abandonne une clé USB suspecte. Nicolas comprend trop tard…",
            ],
        ];

        // Stocks reprennent la donnée de démonstration du prototype (2 titres
        // sous le seuil d'alerte de 20 exemplaires : Loire et Vzduch).
        $defaultStocks = [0, 34, 62, 18, 47, 9, 55, 71, 26, 40, 83, 51];

        foreach ($books as $position => $data) {
            Book::updateOrCreate(
                ['slug' => Str::slug($data['title'])],
                array_merge([
                    'stock' => $defaultStocks[$position],
                    'is_new' => false,
                ], $data, [
                    'position' => $position + 1,
                ])
            );
        }
    }
}
