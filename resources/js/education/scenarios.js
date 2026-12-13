export const QUIZ_SCENARIOS = [
    {
        id: 'sim-gempa',
        title: 'Gempa kuat saat di dalam rumah',
        imageFile: 'edu-gempa-lindung.webp',
        imageAlt: 'Ilustrasi berlindung di bawah meja kokoh saat gempa bumi',
        situation: 'Saat kamu berada di ruang keluarga lantai satu, lantai tiba-tiba berguncang keras sehingga barang di rak mulai jatuh dan kamu sulit berjalan tegak.',
        question: 'Apa tindakan penyelamatan pertama yang paling tepat dilakukan selama guncangan berlangsung?',
        options: [
            {
                code: 'A',
                text: 'Segera merunduk, berlindung di bawah meja kokoh sambil melindungi kepala dan leher, lalu bertahan hingga guncangan berhenti.',
                correct: true,
            },
            {
                code: 'B',
                text: 'Langsung berlari keluar melewati kaca jendela dan rak lemari sementara lantai masih berguncang kuat.',
                correct: false,
            },
            {
                code: 'C',
                text: 'Berdiri di dekat dinding kaca sambil merekam guncangan untuk dibagikan ke grup pesan.',
                correct: false,
            },
        ],
        explanation: 'Merunduk, lindungi kepala, dan berpegangan melindungi kepala dari reruntuhan benda jatuh. Sebagian besar cedera saat gempa terjadi ketika orang berlari panik melewati kaca atau benda yang jatuh. Keluarlah secara tenang menuju area terbuka setelah guncangan mereda.',
        source: 'Panduan Kesiapsiagaan Gempa Bumi BMKG dan BNPB',
    },
    {
        id: 'sim-abu',
        title: 'Abu mulai turun di desa',
        imageFile: 'edu-erupsi-masker.webp',
        imageAlt: 'Ilustrasi memakai masker dan kacamata pelindung saat hujan abu vulkanik',
        situation: 'PVMBG melaporkan erupsi disertai kolom abu terbawa angin menuju arah permukimanmu yang berada di luar radius larangan. Atap rumah dan jalan mulai tertutup abu halus.',
        question: 'Langkah perlindungan kesehatan dan rumah apa yang paling aman dilakukan?',
        options: [
            {
                code: 'A',
                text: 'Menyiram abu tebal di atap dengan air deras agar cepat larut sambil keluar rumah tanpa pelindung mata.',
                correct: false,
            },
            {
                code: 'B',
                text: 'Tetap di dalam ruangan, tutup pintu, jendela, ventilasi, dan penampung air; jika terpaksa keluar, pakai masker N95 atau masker yang rapat serta kacamata pelindung.',
                correct: true,
            },
            {
                code: 'C',
                text: 'Menyalakan AC atau kipas ventilasi luar agar udara luar cepat masuk ke dalam rumah.',
                correct: false,
            },
        ],
        explanation: 'Abu vulkanik terdiri atas partikel batuan tajam yang dapat melukai paru-paru dan mata. Menutup bukaan rumah serta penampung air mencegah paparan dan kontaminasi. Membasahi masker atau kain tidak menambah perlindungan; yang penting rapat di wajah. Menyiram abu tebal di atap justru membuatnya sangat berat dan berisiko merobohkan atap.',
        source: 'Panduan Mitigasi Erupsi Gunung Api PVMBG dan Kemenkes/BNPB',
    },
    {
        id: 'sim-lahar',
        title: 'Hujan deras di puncak gunung',
        imageFile: 'edu-lahar-sungai.webp',
        imageAlt: 'Ilustrasi menjauhi jembatan dan bantaran sungai yang berhulu di gunung api saat hujan deras',
        situation: 'Di rumahmu cuaca hanya gerimis ringan, namun awan gelap pekat dan hujan sangat deras terlihat mengguyur puncak gunung api yang baru saja erupsi. Terdengar gemuruh dari arah sungai berhulu di puncak.',
        question: 'Keputusan keselamatan mana yang wajib diambil segera?',
        options: [
            {
                code: 'A',
                text: 'Tetap melintasi jembatan rendah di atas sungai karena hujan di sekitar rumah tidak terlalu deras.',
                correct: false,
            },
            {
                code: 'B',
                text: 'Mendekati tepi sungai untuk memastikan apakah air mulai keruh sebelum memberi tahu keluarga.',
                correct: false,
            },
            {
                code: 'C',
                text: 'Segera menjauhi bantaran sungai dan jembatan berhulu di puncak gunung menuju tempat yang lebih tinggi serta mengingatkan warga sekitar.',
                correct: true,
            },
        ],
        explanation: 'Lahar hujan (lahar dingin) dapat meluncur sangat cepat membawa batu besar dan lumpur pekat ke hilir meskipun di daerah hilir tidak turun hujan deras. Gemuruh dari hulu adalah tanda bahaya serius untuk segera menjauhi lembah sungai.',
        source: 'Panduan Bahaya Lahar PVMBG – Badan Geologi',
    },
    {
        id: 'sim-longsor',
        title: 'Retakan di lereng belakang rumah',
        imageFile: 'edu-longsor-lereng.webp',
        imageAlt: 'Ilustrasi mengenali retakan lereng dan menjauhi tebing curam saat hujan berkepanjangan',
        situation: 'Setelah hujan deras turun dua hari berturut-turut di daerah perbukitan, kamu melihat retakan tanah baru melebar di tebing belakang rumah, beberapa pohon mulai miring, dan air selokan mendadak keruh.',
        question: 'Apa keputusan paling aman untuk keluargamu?',
        options: [
            {
                code: 'A',
                text: 'Segera mengevakuasi keluarga membawa Tas Siaga menjauh dari lereng ke area datar aman, lalu melapor ke perangkat desa atau BPBD.',
                correct: true,
            },
            {
                code: 'B',
                text: 'Menunggu hingga pagi hari sambil menambal retakan lereng memakai tanah galian di dekat tebing.',
                correct: false,
            },
            {
                code: 'C',
                text: 'Tetap tidur di kamar yang menghadap langsung ke tebing karena belum ada tanah yang jatuh.',
                correct: false,
            },
        ],
        explanation: 'Retakan tanah melebar, kemiringan pohon/tiang, serta perubahan air menjadi keruh merupakan tanda awal kuat gerakan tanah/longsor. Evakuasi dini sebelum runtuhan terjadi sangat menyelamatkan nyawa, terutama pada malam hari saat jarak pandang terbatas.',
        source: 'Panduan Gerakan Tanah PVMBG dan BNPB',
    },
    {
        id: 'sim-tsunami',
        title: 'Gempa kuat dan lama di pantai',
        imageFile: 'edu-tsunami-tinggi.webp',
        imageAlt: 'Ilustrasi segera menuju dataran tinggi setelah gempa kuat di pantai tanpa menunggu laut surut',
        situation: 'Kamu berada di dekat pantai ketika gempa sangat kuat mengguncang selama lebih dari 40 detik hingga orang-orang kesulitan berdiri. Sinyal seluler tiba-tiba hilang dan belum terdengar sirene.',
        question: 'Apa tindakan paling tepat segera setelah guncangan berhenti?',
        options: [
            {
                code: 'A',
                text: 'Pergi ke bibir pantai terlebih dahulu untuk mengecek apakah air laut terlihat surut.',
                correct: false,
            },
            {
                code: 'B',
                text: 'Segera mengevakuasi diri dan keluarga menuju dataran tinggi atau tempat evakuasi sementara mengikuti rambu resmi tanpa menunggu air laut surut atau sirene.',
                correct: true,
            },
            {
                code: 'C',
                text: 'Menunggu di rumah dekat pantai sampai sinyal internet kembali normal untuk membaca berita.',
                correct: false,
            },
        ],
        explanation: 'Gempa kuat dan lama di pesisir adalah peringatan alam utama potensi tsunami. Tidak semua tsunami diawali surutnya air laut, dan gelombang pertama bisa tiba dalam hitungan menit. Evakuasi mandiri ke tempat tinggi segera setelah guncangan mereda adalah kunci keselamatan.',
        source: 'Panduan Evakuasi Mandiri Tsunami BMKG dan BNPB',
    },
];