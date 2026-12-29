/**
 * Official Trilingual Data Module for NWP Engineering Department
 * Contains Official Head Office & Divisional Offices Directory, Map Coordinates,
 * and Complete Citizens' / Clients' Charter (27.01.2025 + Official Final Pages).
 */

const OFFICIAL_DIVISIONS_DATA = {
    "head-office": {
        slug: "head-office",
        name: {
            en: "Head Office",
            si: "ප්‍රධාන කාර්යාලය",
            ta: "தலைமையகம்"
        },
        location: {
            en: "Kurunegala",
            si: "කුරුණෑගල",
            ta: "குருநாகல்"
        },
        address: {
            en: "NWP Engineering Department, 2nd Floor, 3rd Block (Mihisara Building), Provincial Council Office Complex, Kurunegala",
            si: "වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, මිහිසර ගොඩනැගිල්ල (3 වන ගොඩනැගිල්ල), 2 වන මහල, පළාත් සභා කාර්යාල සංකීර්ණය, කුරුණෑගල",
            ta: "வடமேல் மாகாண பொறியியல் திணைக்களம், 2ஆம் மாடி, 3ஆம் தொகுதி (மிஹிசர கட்டிடம்), மாகாண சபை அலுவலக தொகுதி, குருநாகல்"
        },
        phone: "037-2222057",
        fax: "037-2223186",
        email: "info@engdept.nw.gov.lk",
        keyStaffRoles: {
            en: "Provincial Director, Additional Director, Chief Accountant",
            si: "පළාත් අධ්‍යක්ෂ, අතිරේක අධ්‍යක්ෂ, ප්‍රධාන ගණකාධිකාරී",
            ta: "மாகாண பணிப்பாளர், மேலதிக பணிப்பாளர், பிரதம கணக்காளர்"
        },
        mapCoords: null,
        color: "#122340",
        defaultOfficers: [
            { name: "T H M D C E Peiris", title: { en: "Provincial Director", si: "පළාත් අධ්‍යක්ෂ", ta: "மாகாண பணிப்பாளர்" }, phone: "037-2233167", email: "peirishmd@yahoo.com" },
            { name: "E M S B Ekanayake", title: { en: "Additional Director", si: "අතිරේක අධ්‍යක්ෂ", ta: "மேலதிக பணிப்பாளர்" }, phone: "037-2233166", email: "emsbeke@gmail.com" },
            { name: "S D D Rajapakshe", title: { en: "Chief Accountant", si: "ප්‍රධාන ගණකාධිකාරී", ta: "பிரதம கணக்காளர்" }, phone: "037-2222057", email: "damayanthiacc@gmail.com" },
            { name: "W M H D K Wickramasinghe", title: { en: "Chief Engineer (Education)", si: "ප්‍රධාන ඉංජිනේරු (අධ්‍යාපන)", ta: "பிரதம பொறியியலாளர் (கல்வி)" }, phone: "037-2222057", email: "devikawickramasinghe@gmail.com" },
            { name: "D M B Dissanayake", title: { en: "Chief Engineer (Structural Design & O)", si: "ප්‍රධාන ඉංජිනේරු (ව්‍යුහ නිර්මාණ හා වෙනත්)", ta: "பிரதம பொறியியலாளர் (கட்டமைப்பு வடிவமைப்பு)" }, phone: "037-2222057", email: "buddhika84@gmail.com" },
            { name: "R A N A Bandara", title: { en: "Chief Engineer (Health)", si: "ප්‍රධාන ඉංජිනේරු (සෞඛ්‍ය)", ta: "பிரதம பொறியியலாளர் (சுகாதாரம்)" }, phone: "037-2222057", email: "nalakkaarjuna1983@gmail.com" }
        ]
    },
    "kurunegala": {
        slug: "kurunegala",
        name: {
            en: "Kurunegala Division",
            si: "කුරුණෑගල",
            ta: "குருநாகல் பிரிவு"
        },
        location: {
            en: "Kurunegala",
            si: "කුරුණෑගල",
            ta: "குருநாகல்"
        },
        address: {
            en: "Divisional Engineer's Office, Kurunegala Division, NWP Engineering Department, Kurunegala",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, කුරුණෑගල අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, කුරුණෑගල",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், குருநாகல் பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், குருநாகல்"
        },
        phone: "037-2223241",
        fax: "",
        email: "kurueng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 61.5, y: 86 },
        color: "#ef4444",
        defaultOfficers: [
            { name: "G A K M Bandara", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "037-2223241", email: "kasunmrt@yahoo.com" }
        ]
    },
    "kuliyapitiya": {
        slug: "kuliyapitiya",
        name: {
            en: "Kuliyapitiya Division",
            si: "කුලියාපිටිය",
            ta: "குளியாப்பிட்டி பிரிவு"
        },
        location: {
            en: "Kuliyapitiya",
            si: "කුලියාපිටිය",
            ta: "குளியாப்பிட்டி"
        },
        address: {
            en: "Divisional Engineer's Office, Kuliyapitiya Division, NWP Engineering Department, Kuliyapitiya",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, කුලියාපිටිය අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, කුලියාපිටිය",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், குளியாப்பிட்டி பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், குளியாப்பிட்டி"
        },
        phone: "031-2281296",
        fax: "",
        email: "kulieng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 42.5, y: 81.5 },
        color: "#a855f7",
        defaultOfficers: [
            { name: "J A A L Jayasinghe", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "031-2281296", email: "ayeshmantha132@gmail.com" }
        ]
    },
    "wariyapola": {
        slug: "wariyapola",
        name: {
            en: "Wariyapola Division",
            si: "වාරියපොළ",
            ta: "வாரியப்பொல பிரிவு"
        },
        location: {
            en: "Wariyapola",
            si: "වාරියපොළ",
            ta: "வாரியப்பொல"
        },
        address: {
            en: "Divisional Engineer's Office, Wariyapola Division, NWP Engineering Department, Wariyapola",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, වාරියපොළ අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, වාරියපොළ",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், வாரியப்பொல பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், வாரியப்பொல"
        },
        phone: "037-2267229",
        fax: "",
        email: "warieng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 52.5, y: 66.5 },
        color: "#ca8a04",
        defaultOfficers: [
            { name: "M A N Dilrukshika", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "037-2267229", email: "nilminitcp@gmail.com" }
        ]
    },
    "ridigama": {
        slug: "ridigama",
        name: {
            en: "Ridigama Division",
            si: "රිදීගම",
            ta: "ரிதிகம பிரிவு"
        },
        location: {
            en: "Ridigama",
            si: "රිදීගම",
            ta: "ரிதிகம"
        },
        address: {
            en: "Divisional Engineer's Office, Ridigama Division, NWP Engineering Department, Ridigama",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, රිදීගම අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, රිදීගම",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், ரிதிகம பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், ரிதிகம"
        },
        phone: "037-2252033",
        fax: "",
        email: "ridieng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 80.5, y: 74 },
        color: "#64748b",
        defaultOfficers: [
            { name: "W M I P Thilakarathna", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "037-2252033", email: "ipthilakarathna@gmail.com" }
        ]
    },
    "maho": {
        slug: "maho",
        name: {
            en: "Maho Division",
            si: "මහව",
            ta: "மாகோ பிரிவு"
        },
        location: {
            en: "Maho",
            si: "මහව",
            ta: "மாகோ"
        },
        address: {
            en: "Divisional Engineer's Office, Maho Division, NWP Engineering Department, Maho",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, මහව අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, මහව",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், மாகோ பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், மாகோ"
        },
        phone: "037-2275263",
        fax: "",
        email: "mahoeng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 67.5, y: 51 },
        color: "#16a34a",
        defaultOfficers: [
            { name: "K G N Gallage", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "037-2275263", email: "eng.nishangallage@gmail.com" }
        ]
    },
    "wennappuwa": {
        slug: "wennappuwa",
        name: {
            en: "Wennappuwa Division",
            si: "වෙන්නප්පුව",
            ta: "வென்னப்புவ பிரிவு"
        },
        location: {
            en: "Wennappuwa",
            si: "වෙන්නප්පුව",
            ta: "வென்னப்புவ"
        },
        address: {
            en: "Divisional Engineer's Office, Wennappuwa Division, NWP Engineering Department, Wennappuwa",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, වෙන්නප්පුව අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, වෙන්නප්පුව",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், வென்னப்புவ பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், வென்னப்புவ"
        },
        phone: "031-2255587",
        fax: "",
        email: "weneng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 24.5, y: 78 },
        color: "#e11d48",
        defaultOfficers: [
            { name: "P R W Hewawitharana", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "031-2255587", email: "weneng1@yahoo.com" }
        ]
    },
    "puttalam": {
        slug: "puttalam",
        name: {
            en: "Puttalam Division",
            si: "පුත්තලම",
            ta: "புத்தளம் பிரிவு"
        },
        location: {
            en: "Puttalam",
            si: "පුත්තලම",
            ta: "புத்தளம்"
        },
        address: {
            en: "Divisional Engineer's Office, Puttalam Division, NWP Engineering Department, Puttalam",
            si: "ප්‍රාදේශීය ඉංජිනේරු කාර්යාලය, පුත්තලම අංශය, වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව, පුත්තලම",
            ta: "பிரதேச பொறியியலாளர் அலுவலகம், புத்தளம் பிரிவு, வடமேல் மாகாண பொறியியல் திணைக்களம், புத்தளம்"
        },
        phone: "032-2265471",
        fax: "",
        email: "puteng1@yahoo.com",
        keyStaffRoles: {
            en: "Divisional Engineer, Divisional Assistant",
            si: "ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර",
            ta: "பிரதேச பொறியியலாளர், பிரதேச உதவியாளர்"
        },
        mapCoords: { x: 36, y: 45.5 },
        color: "#0284c7",
        defaultOfficers: [
            { name: "R P M Weerasena", title: { en: "Divisional Engineer", si: "ප්‍රාදේශීය ඉංජිනේරු", ta: "பிரதேச பொறியியலாளர்" }, phone: "032-2265471", email: "engprasadnwp@gmail.com" }
        ]
    }
};

const CITIZEN_CHARTER_DATA = {
    en: {
        deptTitle: "North Western Province Engineering Department",
        charterTitle: "Citizens' / Clients' Charter",
        updatedDate: "27.01.2025",
        introPledge: "Our department is committed to fulfilling your service expectations efficiently, impartially, transparently, and responsibly, grounded in honesty, intelligence, courtesy, and subject expertise. Our staff works with dedication, dignity, and a sense of social responsibility to deliver a service filled with trust and satisfaction.",
        headers: {
            serNo: "Ser. No",
            service: "Service",
            documents: "Information & Documents to be Submitted",
            standard: "Service Delivery Standard (Days / Weeks / Months)",
            laws: "Applicable Laws / Regulations / Conditions",
            officers: "Assisting Officers"
        },
        services: [
            {
                no: "1",
                title: "Preparation of architectural, structural, electrical and services plans for building construction and renovation works.",
                officers: "Chief Engineer, Chief Architect, Electrical Engineer, Architect, Planning Administrative Officer, Draughtsperson.",
                subServices: [
                    {
                        code: "1.1",
                        name: "Preparation of standard plans",
                        docs: [
                            "Being a government land with clear confirmed ownership",
                            "Submission of final data and information relevant to the plan",
                            "Submission of surveyor's survey plans",
                            "Receipt of a formal request with approval for the relevant work item"
                        ],
                        standard: "03 Days",
                        laws: "-"
                    },
                    {
                        code: "1.2",
                        name: "Preparation of new plans (Up to Rs. 5 Million)",
                        docs: [
                            "Being a government land with clear confirmed ownership",
                            "Submission of surveyor's survey plans",
                            "Submission of final data relevant to the plan"
                        ],
                        standard: "02 Weeks",
                        laws: "Client's concurrence received within 3 days"
                    },
                    {
                        code: "1.3",
                        name: "Preparation of new plans (Rs. 5 Million to Rs. 25 Million)",
                        docs: [
                            "Being a government land with clear confirmed ownership",
                            "Submission of surveyor's survey plans",
                            "Submission of final data relevant to the plan"
                        ],
                        standard: "06 Weeks",
                        laws: "Client's concurrence received within 1 week"
                    },
                    {
                        code: "1.4",
                        name: "Preparation of new plans (Above Rs. 25 Million)",
                        docs: [
                            "Being a government land with clear confirmed ownership",
                            "Submission of surveyor's survey plans",
                            "Submission of final data relevant to the plan"
                        ],
                        standard: "09 Weeks",
                        laws: "Client's concurrence received within 1 week"
                    }
                ]
            },
            {
                no: "2",
                title: "Preparation of estimates for building construction and renovation works.",
                officers: "Chief Engineer, Chief Architect, Electrical Engineer, Headquarters Engineer, Divisional Engineer, Quantity Surveyor, Technical Officer.",
                subServices: [
                    {
                        code: "2.1",
                        name: "Preparation of estimates below Rs. 5 Million",
                        docs: [
                            "Receipt of a formal request from the relevant institution",
                            "Approval received for the relevant plan / submission of requirements regarding renovations",
                            "Submission of information on allocated funds and funding source for the relevant work"
                        ],
                        standard: "02 Weeks",
                        laws: "-"
                    },
                    {
                        code: "2.2",
                        name: "Preparation of estimates from Rs. 5 Million to Rs. 25 Million",
                        docs: [
                            "Receipt of a formal request from the relevant institution",
                            "Approval received for the relevant plan / submission of requirements regarding renovations",
                            "Submission of information on allocated funds and funding source for the relevant work"
                        ],
                        standard: "03 Weeks",
                        laws: "-"
                    },
                    {
                        code: "2.3",
                        name: "Preparation of estimates above Rs. 25 Million",
                        docs: [
                            "Receipt of a formal request from the relevant institution",
                            "Approval received for the relevant plan / submission of requirements regarding renovations",
                            "Submission of information on allocated funds and funding source for the relevant work"
                        ],
                        standard: "05 Weeks",
                        laws: "-"
                    }
                ]
            },
            {
                no: "3",
                title: "New construction of buildings and other infrastructure facilities.",
                officers: "Chief Engineer, Chief Architect, Divisional Engineer, Quantity Surveyor, Electrical Engineer, Headquarters Engineer, Technical Officer.",
                subServices: [
                    {
                        code: "3.1",
                        name: "Monitoring and supervision",
                        docs: [
                            "Completion of procurement activities and awarding of the contract",
                            "Submission of the agreement relevant to the work item"
                        ],
                        standard: "Within the period specified in contract documents",
                        laws: "-"
                    },
                    {
                        code: "3.2",
                        name: "Approval of Extension of Time",
                        docs: [
                            "Submission of relevant documents in accordance with contractual conditions"
                        ],
                        standard: "Within the period specified in contract documents",
                        laws: "-"
                    },
                    {
                        code: "3.3",
                        name: "Approval of work completion reports",
                        docs: [
                            "Submission of relevant documents in accordance with contractual conditions"
                        ],
                        standard: "Within the period specified in contract documents",
                        laws: "-"
                    },
                    {
                        code: "3.4",
                        name: "Approval of maintenance reports",
                        docs: [
                            "Submission of relevant documents in accordance with contractual conditions",
                            "Client's request letter"
                        ],
                        standard: "Within the period specified in contract documents",
                        laws: "-"
                    },
                    {
                        code: "3.5",
                        name: "Certification of contract payments",
                        docs: [
                            "Submission of relevant documents in accordance with contractual conditions"
                        ],
                        standard: "Within the period specified in contract documents",
                        laws: "-"
                    }
                ]
            },
            {
                no: "4",
                title: "Issuance of condition reports for the demolition of buildings.",
                officers: "Chief Engineer, Electrical Engineer, Headquarters Engineer, Divisional Engineer, Technical Officer.",
                subServices: [
                    {
                        code: "4",
                        name: "Issuance of condition reports for building demolition",
                        docs: [
                            "Receipt of a formal request from the relevant institution",
                            "Receipt of the condition report/application for building demolition with recommendations through proper channels"
                        ],
                        standard: "04 Weeks",
                        laws: "-"
                    }
                ]
            },
            {
                no: "5",
                title: "Issuance of condition reports for building structures.",
                officers: "Chief Engineer, Divisional Engineer, Electrical Engineer, Headquarters Engineer, Technical Officer.",
                subServices: [
                    {
                        code: "5",
                        name: "Issuance of condition reports for building structures",
                        docs: [
                            "Receipt of a formal request from the relevant institution",
                            "Submission of data and documents requested by the Department"
                        ],
                        standard: "03 Weeks",
                        laws: "-"
                    }
                ]
            },
            {
                no: "6",
                title: "Providing training required for civil engineers to obtain full professional qualifications.",
                officers: "Additional Director, Chief Engineer (Structural Design & Other).",
                subServices: [
                    {
                        code: "6",
                        name: "Professional training for Civil Engineers",
                        docs: [
                            "Availability of a vacancy",
                            "Approval of the Chief Secretary obtained for the request"
                        ],
                        standard: "As per IESL requirements",
                        laws: "-"
                    }
                ]
            },
            {
                no: "7",
                title: "Providing practical training in the construction field for students following courses at universities, technical colleges, and other government-recognized technical colleges.",
                officers: "Additional Director, Chief Engineer, Divisional Engineer, Chief Architect, Electrical Engineer, Headquarters Engineer, Technical Officer.",
                subServices: [
                    {
                        code: "7",
                        name: "Practical training in construction",
                        docs: [
                            "Receipt of a request from an approved government institution",
                            "Issuance of a formal appointment letter to the trainee by the Ministry Secretary"
                        ],
                        standard: "As per institutional request",
                        laws: "-"
                    }
                ]
            },
            {
                no: "8",
                title: "Providing information in accordance with the Right to Information Act No. 12 of 2016.",
                officers: "Additional Director (Designated Officer), Chief Accountant, Divisional Engineer (Information Officer).",
                subServices: [
                    {
                        code: "8",
                        name: "Information disclosure under RTI Act No. 12 of 2016",
                        docs: [
                            "Submission of request in Form RTI - 01",
                            "Requested information being in the possession of the Department and no impediment to releasing information under the RTI Act"
                        ],
                        standard: "14 working days from the date of decision to provide information",
                        laws: "Right to Information Act No. 12 of 2016"
                    }
                ]
            }
        ],
        finalPage: {
            expectationTitle: "Our expectation",
            expectationText: "While thanking you for the trust you have placed in our institution, we wish to inform you that you can support us by submitting your requests for our services in a reasonable, fair, and timely manner, and by providing complete and accurate information. You can also support us by having a clear understanding of what can and cannot be expected from us.",
            standardsTitle: "Our standards",
            standardsItems: [
                "We are committed to provide a response to every written request you submit, within the time frame previously communicated by us.",
                "If the required information, written documents, and fees are submitted along with your request, we are bound to provide the requested service within the time frame we have communicated.",
                "In the event that the final decision is delayed or unavoidably delayed, or if a problematic situation arises, we will inform you of the reason."
            ],
            complaintsTitle: "Complaints and Redressal Procedure",
            complaintsIntro: "The staffs of our institution are courteous and committed to providing you with the necessary assistance and services. If you have any complaints related to the above standards, please register them with the following officials.",
            complaintOfficers: [
                {
                    role: "Additional Director",
                    address: "Mihisara Building, 2nd Floor, Provincial Council Office Complex, Kurunegala",
                    phone: "037-2233166",
                    fax: "037-2223186",
                    email: "info@engdept.nw.gov.lk"
                },
                {
                    role: "Administrative Officer",
                    address: "Mihisara Building, 2nd Floor, Provincial Council Office Complex, Kurunegala",
                    phone: "037-2222700",
                    fax: "037-2223186",
                    email: "info@engdept.nw.gov.lk"
                }
            ],
            suggestionsIntro: "We gladly welcome the suggestions submitted by you,",
            suggestionsPoints: [
                "a. Please send your details along with your willingness to provide your guidance or share your views regarding the matters included in this charter to info@engdept.nw.gov.lk, our email address.",
                "b. The Citizens' Charter is a collective effort between you and us to improve the quality of services we provide. You can support us in further enhancing the services offered by providing information through the telephone numbers listed below."
            ],
            commitmentBanner: "We are committed to continuously reviewing and improving the services provided under this charter!",
            director: {
                role: "Provincial Engineering Director",
                address: "Mihisara Building, 2nd Floor, Provincial Council Office Complex, Kurunegala",
                phone: "037-2233167",
                fax: "037-2223186",
                email: "info@engdept.nw.gov.lk"
            }
        }
    },
    si: {
        deptTitle: "වයඹ ඉංජිනේරු දෙපාර්තමේන්තුව",
        charterTitle: "පුරවැසි / සේවාලාභී ප්‍රඥප්තිය",
        updatedDate: "27.01.2025",
        introPledge: "අප දෙපාර්තමේන්තුව, අවංක භාවය, බුද්ධිමත්භාවය, ආචාරශීලීත්වය සහ විෂය පරිශීලනය මූලික කරගෙන, අපක්ෂපාතීව, විනිවිද භාවයෙන් හා වගකීමෙන් යුතුව, කාර්යක්ෂමව ඔබගේ සේවා අපේක්ෂා සපුරාලීමට කැපවී ඇති අතර, ඒ සඳහා අපගේ කාර්ය මණ්ඩලය ගෞරවය සහ සමාජ වගකීමක හැඟීමකින්, ඔබට විශ්වාසය හා තෘප්තිය පිරුණු සේවාවක් ලබාදීමට කැපවීමකින් කටයුතු කරයි.",
        headers: {
            serNo: "අනු අංකය",
            service: "සේවාව",
            documents: "ඉදිරිපත් කළ යුතු තොරතුරු හා ලේඛන",
            standard: "සේවය ලබා දීමේ ප්‍රමිත (දින, සති, මාස)",
            laws: "අදාළ නීති / රෙගුලාසි / කොන්දේසි",
            officers: "සහාය වන නිලධාරීන්"
        },
        services: [
            {
                no: "1",
                title: "ගොඩනැගිලි ඉදිකිරීම් හා අලුත්වැඩියා කටයුතු සඳහා වාස්තු විද්‍යාඥ සැලසුම්, ව්‍යුහ නිර්මාණ, විදුලි හා සේවා සැලසුම් සකස් කිරීම.",
                officers: "ප්‍රධාන ඉංජිනේරු, ප්‍රධාන වාස්තු විද්‍යාඥ, විදුලි ඉංජිනේරු, වාස්තු විද්‍යාඥ, සැලසුම් පරිපාලන නිලධාරී, සැලසුම් ශිල්පී.",
                subServices: [
                    {
                        code: "1.1",
                        name: "සම්මත සැලසුම් සකස් කිරීම",
                        docs: [
                            "නිරවුල් අයිතිය තහවුරු කරන ලද රජයේ ඉඩමක් වීම",
                            "සැලැස්මට අදාළ අවසන් දත්ත හා තොරතුරු ලබාදීම",
                            "මිනින්දෝරු පිඹුරුපත් ලබා දී තිබීම",
                            "අදාළ වැඩ විෂයය සඳහා අනුමැතිය සහිත විධිමත් ඉල්ලීමක් ලැබී තිබීම"
                        ],
                        standard: "දින 03",
                        laws: "-"
                    },
                    {
                        code: "1.2",
                        name: "නව සැලසුම් සකස් කිරීම (රුපියල් මිලියන 05 දක්වා)",
                        docs: [
                            "නිරවුල් අයිතිය තහවුරු කරන ලද රජයේ ඉඩමක් වීම",
                            "මිනින්දෝරු පිඹුරුපත් ලබා දී තිබීම",
                            "සැලැස්මට අදාළ අවසන් දත්තයන් ලබා දී තිබීම"
                        ],
                        standard: "සති 02",
                        laws: "සේවා ලාභියාගේ එකඟතාවය දින 3 ක් තුළ ලැබීම"
                    },
                    {
                        code: "1.3",
                        name: "නව සැලසුම් සකස් කිරීම (රුපියල් මිලියන 05 සිට රුපියල් මිලියන 25 දක්වා)",
                        docs: [
                            "නිරවුල් අයිතිය තහවුරු කරන ලද රජයේ ඉඩමක් වීම",
                            "මිනින්දෝරු පිඹුරුපත් ලබා දී තිබීම",
                            "සැලැස්මට අදාළ අවසන් දත්තයන් ලබා දී තිබීම"
                        ],
                        standard: "සති 06",
                        laws: "සේවා ලාභියාගේ එකඟතාවය සති 1 ක් තුළ ලැබීම"
                    },
                    {
                        code: "1.4",
                        name: "නව සැලසුම් සකස් කිරීම (රුපියල් මිලියන 25 ට වැඩි)",
                        docs: [
                            "නිරවුල් අයිතිය තහවුරු කරන ලද රජයේ ඉඩමක් වීම",
                            "මිනින්දෝරු පිඹුරුපත් ලබා දී තිබීම",
                            "සැලැස්මට අදාළ අවසන් දත්තයන් ලබා දී තිබීම"
                        ],
                        standard: "සති 09",
                        laws: "සේවා ලාභියාගේ එකඟතාවය සති 1 ක් තුළ ලැබීම"
                    }
                ]
            },
            {
                no: "2",
                title: "ගොඩනැගිලි ඉදිකිරීම් හා අලුත්වැඩියා කටයුතු සඳහා ඇස්තමේන්තු සකස් කිරීම.",
                officers: "ප්‍රධාන ඉංජිනේරු, ප්‍රධාන වාස්තු විද්‍යාඥ, විදුලි ඉංජිනේරු, මූලස්ථාන ඉංජිනේරු, ප්‍රාදේශීය ඉංජිනේරු, ප්‍රමාණ සමීක්ෂක, කාර්මික නිලධාරී.",
                subServices: [
                    {
                        code: "2.1",
                        name: "රුපියල් මිලියන 5 ට අඩු ඇස්තමේන්තු සකස් කිරීම",
                        docs: [
                            "අදාළ ආයතනයෙන් විධිමත් ඉල්ලීමක් ලැබී තිබීම",
                            "අදාළ සැලසුම සඳහා අනුමැතිය ලැබී තිබීම / අලුත්වැඩියාවන් සම්බන්ධව අවශ්‍යතා ඉදිරිපත් කර තිබීම",
                            "අදාළ කාර්යය සඳහා වෙන් කරන ලද මුදල හා මූල්‍ය ප්‍රභවය පිළිබඳ තොරතුරු ලබා දී තිබීම"
                        ],
                        standard: "සති 02",
                        laws: "-"
                    },
                    {
                        code: "2.2",
                        name: "රුපියල් මිලියන 5 සිට රුපියල් මිලියන 25 දක්වා ඇස්තමේන්තු සකස් කිරීම",
                        docs: [
                            "අදාළ ආයතනයෙන් විධිමත් ඉල්ලීමක් ලැබී තිබීම",
                            "අදාළ සැලසුම සඳහා අනුමැතිය ලැබී තිබීම / අලුත්වැඩියාවන් සම්බන්ධව අවශ්‍යතා ඉදිරිපත් කර තිබීම",
                            "අදාළ කාර්යය සඳහා වෙන් කරන ලද මුදල හා මූල්‍ය ප්‍රභවය ලබා දී තිබීම"
                        ],
                        standard: "සති 03",
                        laws: "-"
                    },
                    {
                        code: "2.3",
                        name: "රුපියල් මිලියන 25 ට වැඩි ඇස්තමේන්තු සකස් කිරීම",
                        docs: [
                            "අදාළ ආයතනයෙන් විධිමත් ඉල්ලීමක් ලැබී තිබීම",
                            "අදාළ සැලසුම සඳහා අනුමැතිය ලැබී තිබීම / අලුත්වැඩියාවන් සම්බන්ධව අවශ්‍යතා ඉදිරිපත් කර තිබීම",
                            "අදාළ කාර්යය සඳහා වෙන් කරන ලද මුදල හා මූල්‍ය ප්‍රභවය පිළිබඳ තොරතුරු ලබා දී තිබීම"
                        ],
                        standard: "සති 05",
                        laws: "-"
                    }
                ]
            },
            {
                no: "3",
                title: "ගොඩනැගිලි හා වෙනත් යටිතල පහසුකම් අලුතින් ඉදි කිරීම.",
                officers: "ප්‍රධාන ඉංජිනේරු, ප්‍රධාන වාස්තු විද්‍යාඥ, ප්‍රාදේශීය ඉංජිනේරු, ප්‍රමාණ සමීක්ෂක, විදුලි ඉංජිනේරු, මූලස්ථාන ඉංජිනේරු, කාර්මික නිලධාරී.",
                subServices: [
                    {
                        code: "3.1",
                        name: "අධීක්ෂණය හා සුපරීක්ෂණය",
                        docs: [
                            "ප්‍රසම්පාදන කටයුතු සිදු කර කොන්ත්‍රාත් ප්‍රදානය කර අවසන් කර තිබීම",
                            "වැඩ විෂයයට අදාළ ගිවිසුම ලබා දී තිබීම"
                        ],
                        standard: "ගිවිසුම්ගත ලේඛන අනුව දක්වා ඇති කාලය තුළ",
                        laws: "-"
                    },
                    {
                        code: "3.2",
                        name: "කල් දිගු අනුමත කිරීම",
                        docs: [
                            "ගිවිසුම්ගත කොන්දේසි වලට අනුව අදාළ ලේඛන ලබා දී තිබීම"
                        ],
                        standard: "ගිවිසුම්ගත ලේඛන අනුව දක්වා ඇති කාලය තුළ",
                        laws: "-"
                    },
                    {
                        code: "3.3",
                        name: "වැඩ නිමි වාර්තා අනුමත කිරීම",
                        docs: [
                            "ගිවිසුම්ගත කොන්දේසි වලට අනුව අදාළ ලේඛන ලබා දී තිබීම"
                        ],
                        standard: "ගිවිසුම්ගත ලේඛන අනුව දක්වා ඇති කාලය තුළ",
                        laws: "-"
                    },
                    {
                        code: "3.4",
                        name: "නඩත්තු වාර්තා අනුමත කිරීම",
                        docs: [
                            "ගිවිසුම්ගත කොන්දේසි වලට අනුව අදාළ ලේඛන ලබා දී තිබීම",
                            "සේවා ලාභියාගේ ඉල්ලීම් ලිපිය"
                        ],
                        standard: "ගිවිසුම්ගත ලේඛන අනුව දක්වා ඇති කාලය තුළ",
                        laws: "-"
                    },
                    {
                        code: "3.5",
                        name: "කොන්ත්‍රාත් ගෙවීම් සහතික කිරීම",
                        docs: [
                            "ගිවිසුම්ගත කොන්දේසි වලට අනුව අදාළ ලේඛන ලබා දී තිබීම"
                        ],
                        standard: "ගිවිසුම්ගත ලේඛන අනුව දක්වා ඇති කාලය තුළ",
                        laws: "-"
                    }
                ]
            },
            {
                no: "4",
                title: "ගොඩනැගිලි කඩා ඉවත් කිරීමට අදාළ තත්ත්ව වාර්තා ලබා දීම.",
                officers: "ප්‍රධාන ඉංජිනේරු, විදුලි ඉංජිනේරු, මූලස්ථාන ඉංජිනේරු, ප්‍රාදේශීය ඉංජිනේරු, කාර්මික නිලධාරී.",
                subServices: [
                    {
                        code: "4",
                        name: "ගොඩනැගිලි කඩා ඉවත් කිරීමට අදාළ තත්ත්ව වාර්තා ලබා දීම",
                        docs: [
                            "අදාළ ආයතනයෙන් විධිමත් ඉල්ලීමක් ලැබී තිබීම",
                            "ගොඩනැගිලි කඩා ඉවත් කිරීමට අදාළ අයදුම්පත / තත්ත්ව වාර්තාව නිර්දේශ සහිතව ලැබී තිබීම"
                        ],
                        standard: "සති 04",
                        laws: "-"
                    }
                ]
            },
            {
                no: "5",
                title: "ගොඩනැගිලි නිර්මිත වල තත්ත්ව වාර්තා ලබා දීම.",
                officers: "ප්‍රධාන ඉංජිනේරු, ප්‍රාදේශීය ඉංජිනේරු, විදුලි ඉංජිනේරු, මූලස්ථාන ඉංජිනේරු, කාර්මික නිලධාරී.",
                subServices: [
                    {
                        code: "5",
                        name: "ගොඩනැගිලි නිර්මිත වල තත්ත්ව වාර්තා ලබා දීම",
                        docs: [
                            "අදාළ ආයතනයෙන් විධිමත් ඉල්ලීමක් ලැබී තිබීම",
                            "දෙපාර්තමේන්තුවෙන් ඉල්ලුම් කරනු ලබන දත්තයන් හා ලියකියවිලි ලබා දී තිබීම"
                        ],
                        standard: "සති 03",
                        laws: "-"
                    }
                ]
            },
            {
                no: "6",
                title: "සිවිල් ඉංජිනේරුවරුන්ගේ පූර්ණ වෘත්තීය සුදුසුකම් ලබා ගැනීමට අවශ්‍ය පුහුණුව ලබා දීම.",
                officers: "අතිරේක අධ්‍යක්ෂ, ප්‍රධාන ඉංජිනේරු (ව්‍යූහගත නිර්මාණ හා වෙනත්).",
                subServices: [
                    {
                        code: "6",
                        name: "සිවිල් ඉංජිනේරුවරුන්ගේ වෘත්තීය පුහුණුව",
                        docs: [
                            "පුරප්පාඩුවක් තිබීම",
                            "එම ඉල්ලීම සඳහා ප්‍රධාන ලේකම්ගේ අනුමැතිය ලැබී තිබීම"
                        ],
                        standard: "IESL අවශ්‍යතා අනුව",
                        laws: "-"
                    }
                ]
            },
            {
                no: "7",
                title: "විශ්ව විද්‍යාල, කාර්මික විද්‍යාල හා වෙනත් රජයේ පිළිගත් තාක්ෂණ විද්‍යාලවල පාඨමාලා හදාරන්නන්ට ඉදිකිරීම් ක්ෂේත්‍රය සම්බන්ධ ප්‍රායෝගික පුහුණුව ලබා දීම.",
                officers: "අතිරේක අධ්‍යක්ෂ, ප්‍රධාන ඉංජිනේරු, ප්‍රාදේශීය ඉංජිනේරු, ප්‍රධාන වාස්තු විද්‍යාඥ, විදුලි ඉංජිනේරු, මූලස්ථාන ඉංජිනේරු, කාර්මික නිලධාරී.",
                subServices: [
                    {
                        code: "7",
                        name: "ඉදිකිරීම් ක්ෂේත්‍රයේ ප්‍රායෝගික පුහුණුව",
                        docs: [
                            "අනුමත රාජ්‍ය ආයතනයකින් ඉල්ලීමක් ලැබී තිබීම",
                            "අමාත්‍යංශ ලේකම් විසින් අදාළ පුහුණුලාභියාට විධිමත් පත්වීම් ලිපියක් නිකුත් කර තිබීම"
                        ],
                        standard: "ආයතනයේ ඉල්ලීම අනුව",
                        laws: "-"
                    }
                ]
            },
            {
                no: "8",
                title: "2016 අංක 12 දරණ තොරතුරු දැනගැනීමේ අයිතිවාසිකම් පිළිබඳ පනත අනුව තොරතුරු ලබා දීම.",
                officers: "නම් කරන ලද නිලධාරී / තොරතුරු නිලධාරී (අතිරේක අධ්‍යක්ෂ, ප්‍රධාන ගණකාධිකාරී, ප්‍රාදේශීය ඉංජිනේරු).",
                subServices: [
                    {
                        code: "8",
                        name: "තොරතුරු දැනගැනීමේ පනත අනුව තොරතුරු ලබා දීම",
                        docs: [
                            "RTI - 01 ආකෘතියෙන් ඉල්ලීම ඉදිරිපත් කර තිබීම",
                            "ඉල්ලන ලද තොරතුරු දෙපාර්තමේන්තුව සතුව තිබීම හා තොරතුරු දැනගැනීමේ පනත අනුව තොරතුරු නිකුත් කිරීමේ බාධාවක් නොතිබීම"
                        ],
                        standard: "තොරතුරු ලබා දීමට තීරණය කරන ලද දින සිට වැඩකරන දින 14",
                        laws: "2016 අංක 12 දරණ තොරතුරු දැනගැනීමේ අයිතිවාසිකම් පිළිබඳ පනත"
                    }
                ]
            }
        ],
        finalPage: {
            expectationTitle: "අපගේ අපේක්ෂාව",
            expectationText: "අප ආයතනය කෙරෙහි ඔබ තබා ඇති විශ්වාසය ගැන ඔබට ස්තුති කරන අතර, අපගේ සේවය සඳහා ඔබ විසින් කරනු ලබන ඉල්ලීම්, යුක්ති සහගත, සාධාරණ සහ නියමිත කලට ඉදිරිපත් කිරීමෙන් ද, අංග සම්පූර්ණ නිවැරදි තොරතුරු ඉදිරිපත් කිරීමෙන් ද, අපගෙන් අපේක්ෂා කළ හැකි සහ අපේක්ෂා කළ නොහැකි දේ පිළිබඳ ප්‍රමාණවත් අවබෝධයක් ලබා තිබීම මඟින් ද ඔබට අපට සහයෝගය පළ කළ හැකි බව දන්වනු කැමැත්තෙමු.",
            standardsTitle: "අපගේ ප්‍රමිතීන්",
            standardsItems: [
                "ඔබගෙන් ලැබෙන සෑම ලිඛිත ඉල්ලීමකටම අපේ ප්‍රතිචාරය අප විසින් දැනුම් දී ඇති කාල පරාසය තුළ ඔබට ලබාදීමට අප බැඳී සිටින්නෙමු.",
                "ඔබේ ඉල්ලීම සමඟ ඉල්ලා ඇති තොරතුරු, ලිඛිත ලියකියවිලි සහ ගාස්තු ඉදිරිපත් කර ඇත්තේ නම්, ඔබ ඉල්ලා ඇති සේවය අප විසින් දැනුම් දී ඇති කාල පරාසය තුළ ඔබට ලබාදීමට අපි බැඳී සිටින්නෙමු.",
                "අවසාන තීරණය ගැනීම ප්‍රමාද විය හැකි හෝ අනිවාර්යයෙන්ම ප්‍රමාද වන අවස්ථාවක දී හෝ ගැටලු සහගත තත්ත්වයක් උද්ගත වූ විටක එයට හේතුව අප විසින් දන්වනු ලැබේ."
            ],
            complaintsTitle: "පැමිණිලි සහ සහන ලබාදීමේ ක්‍රමවේදය",
            complaintsIntro: "අප ආයතනයේ කාර්ය මණ්ඩලය ආචාර සම්පන්නව, අවශ්‍ය උපකාරය හා සේවාවන් ඔබට ලබා දෙනු ලැබේ. ඉහත සඳහන් ප්‍රමිතීන් හා සම්බන්ධ ඔබට ඇති පැමිණිලි පහත සඳහන් නිලධාරීන් වෙත කරුණාකර ලියාපදිංචි කරන්න.",
            complaintOfficers: [
                {
                    role: "අතිරේක අධ්‍යක්ෂ",
                    address: "මිහිසර ගොඩනැගිල්ල, දෙවන මහල, පළාත් සභා කාර්යාල සංකීර්ණය, කුරුණෑගල",
                    phone: "037-2233166",
                    fax: "037-2223186",
                    email: "info@engdept.nw.gov.lk"
                },
                {
                    role: "පරිපාලන නිලධාරී",
                    address: "මිහිසර ගොඩනැගිල්ල, දෙවන මහල, පළාත් සභා කාර්යාල සංකීර්ණය, කුරුණෑගල",
                    phone: "037-2222700",
                    fax: "037-2223186",
                    email: "info@engdept.nw.gov.lk"
                }
            ],
            suggestionsIntro: "සේවාලාභී මහජන ඔබෙන් ඉදිරිපත් වන යෝජනා අපි සතුටින් භාර ගනිමු.",
            suggestionsPoints: [
                "අ. මෙම ප්‍රඥප්තියට ඇතුළත් කර ඇති කරුණු පිළිබඳ ඔබේ උපදෙස් ලබා ගැනීමට හෝ ඔබේ අදහස් ලබාදීමට ඔබ දක්වන කැමැත්ත ඇතුළත් කර ඔබගේ විස්තර info@engdept.nw.gov.lk අපගේ විද්‍යුත් ලිපිනයට යොමු කරන්න.",
                "ආ. පුරවැසි ප්‍රඥප්තිය, අප විසින් සපයනු ලබන සේවාවන්ගේ ගුණාත්මක භාවය වැඩි දියුණු කිරීම සඳහා ඔබත් අපත් එක්ව දරන ඒකාබද්ධ ප්‍රයත්නයකි. ඔබට ලබාදෙන සේවය තවත් වැඩි දියුණු කිරීමට පහත දක්වා ඇති දුරකථන අංක වලට විස්තර ලබා දීමෙන් ඔබට සහාය විය හැක."
            ],
            commitmentBanner: "ප්‍රඥප්තිය යටතේ ලබාදෙන සේවාවන් නිරතුරුව සංශෝධනය කිරීමට සහ වැඩිදියුණු කිරීමට අපි බැඳී සිටිමු!",
            director: {
                role: "පළාත් ඉංජිනේරු අධ්‍යක්ෂ",
                address: "මිහිසර ගොඩනැගිල්ල, දෙවන මහල, පළාත් සභා කාර්යාල සංකීර්ණය, කුරුණෑගල",
                phone: "037-2233167",
                fax: "037-2223186",
                email: "info@engdept.nw.gov.lk"
            }
        }
    },
    ta: {
        deptTitle: "வடமேல் மாகாண பொறியியல் திணைக்களம்",
        charterTitle: "குடிமக்கள் / சேவைப் பெறுநர் சாசனம்",
        updatedDate: "27.01.2025",
        introPledge: "எமது திணைக்களம் நேர்மை, அறிவாற்றல், நற்பண்பு மற்றும் விடயப் பரிசீலனையை அடிப்படையாகக் கொண்டு, பக்கச்சார்பின்றி, வெளிப்படைத்தன்மை மற்றும் பொறுப்புக்கூறலுடன் உமது சேவை எதிர்பார்ப்புகளை வினைத்திறனாக நிறைவேற்ற அர்ப்பணித்துள்ளதுடன், அதற்காக எமது பணியாளர்கள் கௌரவத்துடனும் சமூகப் பொறுப்புணர்வுடனும் உமக்கு நம்பிக்கையும் திருப்தியும் நிறைந்த சேவையை வழங்க அர்ப்பணிப்புடன் செயற்படுகின்றனர்.",
        headers: {
            serNo: "தொடர் இல",
            service: "சேவை",
            documents: "முன்வைக்கப்பட வேண்டிய தகவல்களும் ஆவணங்களும்",
            standard: "சேவை வழங்கும் நியமம் (தினம் / வாரம் / மாதம்)",
            laws: "பொருத்தமான சட்டம் / கட்டளைகள் / நிபந்தனைகள்",
            officers: "உதவிக்கான அதிகாரி"
        },
        services: [
            {
                no: "1",
                title: "கட்டிட நிர்மாணம் மற்றும் புனரமைப்புக்காக கட்டிடக் கலை, கட்டமைப்பு வடிவமைப்பு, மின்சாரம் மற்றும் சேவை வழங்குதல்.",
                officers: "பிரதம பொறியியலாளர், பிரதம கட்டிட வடிவமைப்பாளர், மின் சக்தி பொறியியலாளர், கட்டிடக் கலைஞர், திட்டமிடல் நிருவாக அதிகாரி, திட்டமிடல் கலைஞர்.",
                subServices: [
                    {
                        code: "1.1",
                        name: "ஏற்றுக்கொள்ளப்பட்ட திட்டமிடல் தயாரித்தல்",
                        docs: [
                            "தனி உரிமை உறுதிப்படுத்தப்பட்ட அரச காணியாக இருத்தல்",
                            "திட்டமிடலுக்குப் பொருத்தமான இறுதித் தரவுகள் மற்றும் தகவல்களை வழங்குதல்",
                            "நில அளவையாளர் அளவை வரைபடங்கள் வழங்கப்பட்டு இருத்தல் வேண்டும்",
                            "குறிப்பிட்ட விடயம் தொடர்பான அனுமதியுடன் முறையான வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்"
                        ],
                        standard: "03 நாட்கள்",
                        laws: "-"
                    },
                    {
                        code: "1.2",
                        name: "புதிய திட்டமிடல் தயாரித்தல் (ரூ. 05 மில்லியன் வரை)",
                        docs: [
                            "தனி உரிமை உறுதிப்படுத்தப்பட்ட அரச காணியாக இருத்தல்",
                            "நில அளவையாளர் அளவை வரைபடங்கள் வழங்கப்பட்டு இருத்தல் வேண்டும்",
                            "திட்டமிடலுக்குப் பொருத்தமான இறுதித் தரவுகள் மற்றும் தகவல்களை வழங்குதல்"
                        ],
                        standard: "02 வாரங்கள்",
                        laws: "சேவைப் பெறுநரின் இணக்கம் 3 நாட்களில் கிடைத்தல்"
                    },
                    {
                        code: "1.3",
                        name: "புதிய திட்டமிடல் தயாரித்தல் (ரூ. 05 மில்லியன் முதல் ரூ. 25 மில்லியன் வரை)",
                        docs: [
                            "தனி உரிமை உறுதிப்படுத்தப்பட்ட அரச காணியாக இருத்தல்",
                            "நில அளவையாளர் அளவை வரைபடங்கள் வழங்கப்பட்டு இருத்தல் வேண்டும்",
                            "திட்டமிடலுக்குப் பொருத்தமான இறுதித் தரவுகள் மற்றும் தகவல்களை வழங்குதல்"
                        ],
                        standard: "06 வாரங்கள்",
                        laws: "சேவைப் பெறுநரின் இணக்கம் 1 வாரத்தில் கிடைத்தல்"
                    },
                    {
                        code: "1.4",
                        name: "புதிய திட்டமிடல் தயாரித்தல் (ரூ. 25 மில்லியனுக்கு மேல்)",
                        docs: [
                            "தனி உரிமை உறுதிப்படுத்தப்பட்ட அரச காணியாக இருத்தல்",
                            "நில அளவையாளர் அளவை வரைபடங்கள் வழங்கப்பட்டு இருத்தல் வேண்டும்",
                            "திட்டமிடலுக்குப் பொருத்தமான இறுதித் தரவுகள் மற்றும் தகவல்களை வழங்குதல்"
                        ],
                        standard: "09 வாரங்கள்",
                        laws: "சேவைப் பெறுநரின் இணக்கம் 1 வாரத்தில் கிடைத்தல்"
                    }
                ]
            },
            {
                no: "2",
                title: "கட்டிட நிர்மாணம் மற்றும் புனரமைப்புக்கான மதிப்பீடு.",
                officers: "பிரதம பொறியியலாளர், பிரதம கட்டிட வடிவமைப்பாளர், மின் சக்தி பொறியியலாளர், தலைமையகப் பொறியியலாளர், பிரதேச பொறியியலாளர், அளவை நிர்ணய அதிகாரி, தொழில்நுட்ப அதிகாரி.",
                subServices: [
                    {
                        code: "2.1",
                        name: "ரூ. 5 மில்லியனுக்குக் குறைவான திட்டமிடல் தயாரித்தல்",
                        docs: [
                            "தொடர்புடைய நிறுவனத்தின் முறையான வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்",
                            "குறிப்பிட்ட திட்டமிடலுக்கான அனுமதி கிடைக்கப்பெற்று இருத்தல் / புனர்நிர்மாணம் தொடர்பான தேவைப்பாடு முன்வைக்கப்பட்டிருத்தல்",
                            "குறிப்பிட்ட விடயம் தொடர்பாக ஒதுக்கப்பட்ட நிதி மற்றும் நிதி ஊட்டல் தொடர்பான தகவல்கள் கிடைக்கப்பெற்று இருத்தல்"
                        ],
                        standard: "02 வாரங்கள்",
                        laws: "-"
                    },
                    {
                        code: "2.2",
                        name: "ரூ. 5 மில்லியன் முதல் ரூ. 25 மில்லியன் வரை திட்டமிடல் தயாரித்தல்",
                        docs: [
                            "தொடர்புடைய நிறுவனத்தின் முறையான வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்",
                            "குறிப்பிட்ட திட்டமிடலுக்கான அனுமதி கிடைக்கப்பெற்று இருத்தல் / புனர்நிர்மாணம் தொடர்பான தேவைப்பாடு முன்வைக்கப்பட்டிருத்தல்",
                            "குறிப்பிட்ட விடயம் தொடர்பாக ஒதுக்கப்பட்ட நிதி மற்றும் நிதி ஊட்டல் தொடர்பான தகவல்கள் கிடைக்கப்பெற்று இருத்தல்"
                        ],
                        standard: "03 வாரங்கள்",
                        laws: "-"
                    },
                    {
                        code: "2.3",
                        name: "ரூ. 25 மில்லியனுக்கு அதிகமான திட்டமிடல் தயாரித்தல்",
                        docs: [
                            "தொடர்புடைய நிறுவனத்தின் முறையான வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்",
                            "குறிப்பிட்ட திட்டமிடலுக்கான அனுமதி கிடைக்கப்பெற்று இருத்தல் / புனர்நிர்மாணம் தொடர்பான தேவைப்பாடு முன்வைக்கப்பட்டிருத்தல்",
                            "குறிப்பிட்ட விடயம் தொடர்பாக ஒதுக்கப்பட்ட நிதி மற்றும் நிதி ஊட்டல் தொடர்பான தகவல்கள் கிடைக்கப்பெற்று இருத்தல்"
                        ],
                        standard: "05 வாரங்கள்",
                        laws: "-"
                    }
                ]
            },
            {
                no: "3",
                title: "கட்டிடங்கள் மற்றும் ஏனைய உட்கட்டமைப்பு வசதிகள் புதிதாக அமைத்தல்.",
                officers: "பிரதம பொறியியலாளர், பிரதம கட்டிட வடிவமைப்பாளர், பிரதேச பொறியியலாளர், அளவை நிர்ணய அதிகாரி, மின் சக்தி பொறியியலாளர், தலைமையகப் பொறியியலாளர், தொழில்நுட்ப அதிகாரி.",
                subServices: [
                    {
                        code: "3.1",
                        name: "கண்காணிப்பு மற்றும் மேற்பார்வை",
                        docs: [
                            "கொள்வனவு நடவடிக்கை மேற்கொள்கின்ற ஒப்பந்தம் செய்யப்பட்டிருத்தல்",
                            "வேலைத் திட்டத்திற்கான உடன்படிக்கை வழங்கப்பட்டிருத்தல்"
                        ],
                        standard: "உடன்படிக்கை ஆவணங்களுக்கு அமைய வழங்கப்பட்டுள்ள காலம்",
                        laws: "-"
                    },
                    {
                        code: "3.2",
                        name: "கால நீடிப்பு அனுமதித்தல்",
                        docs: [
                            "உடன்படிக்கையில் உள்ளடக்கப்பட்ட நிபந்தனைகளுக்கு இணங்க ஆவணங்கள் வழங்கப்பட்டிருத்தல் வேண்டும்"
                        ],
                        standard: "உடன்படிக்கை ஆவணங்களுக்கு அமைய வழங்கப்பட்டுள்ள காலம்",
                        laws: "-"
                    },
                    {
                        code: "3.3",
                        name: "செய்து முடிக்கப்பட்ட வேலை அறிக்கை அனுமதித்தல்",
                        docs: [
                            "உடன்படிக்கையில் உள்ளடக்கப்பட்ட நிபந்தனைகளுக்கு இணங்க ஆவணங்கள் வழங்கப்பட்டிருத்தல் வேண்டும்"
                        ],
                        standard: "உடன்படிக்கை ஆவணங்களுக்கு அமைய வழங்கப்பட்டுள்ள காலம்",
                        laws: "-"
                    },
                    {
                        code: "3.4",
                        name: "பராமரிப்பு அறிக்கை அனுமதித்தல்",
                        docs: [
                            "உடன்படிக்கையில் உள்ளடக்கப்பட்ட நிபந்தனைகளுக்கு இணங்க ஆவணங்கள் வழங்கப்பட்டிருத்தல் வேண்டும்",
                            "சேவைப் பெறுநரின் வேண்டுகோள் கடிதம்"
                        ],
                        standard: "உடன்படிக்கை ஆவணங்களுக்கு அமைய வழங்கப்பட்டுள்ள காலம்",
                        laws: "-"
                    },
                    {
                        code: "3.5",
                        name: "ஒப்பந்தக் கொடுப்பனவு உறுதிப்படுத்தல்",
                        docs: [
                            "உடன்படிக்கையில் உள்ளடக்கப்பட்ட நிபந்தனைகளுக்கு இணங்க ஆவணங்கள் வழங்கப்பட்டிருத்தல் வேண்டும்"
                        ],
                        standard: "உடன்படிக்கை ஆவணங்களுக்கு அமைய வழங்கப்பட்டுள்ள காலம்",
                        laws: "-"
                    }
                ]
            },
            {
                no: "4",
                title: "கட்டிடங்கள் அகற்றுவதற்கான தரச்சான்றிதழ் வழங்குதல்.",
                officers: "பிரதம பொறியியலாளர், மின் சக்தி பொறியியலாளர், தலைமையகப் பொறியியலாளர், பிரதேச பொறியியலாளர், தொழில்நுட்ப அதிகாரி.",
                subServices: [
                    {
                        code: "4",
                        name: "கட்டிடங்கள் அகற்றுவதற்கான தரச்சான்றிதழ் வழங்குதல்",
                        docs: [
                            "தொடர்புடைய நிறுவனத்தின் முறையான வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்",
                            "பொருத்தமான தரப்புகளின் சிபாரிசுடன் விண்ணப்பம் கிடைக்கப்பெற்று இருத்தல்"
                        ],
                        standard: "04 வாரங்கள்",
                        laws: "-"
                    }
                ]
            },
            {
                no: "5",
                title: "நிர்மாணக் கட்டிடங்களின் தரச்சான்றிதழ் வழங்குதல்.",
                officers: "பிரதம பொறியியலாளர், பிரதேச பொறியியலாளர், தலைமையகப் பொறியியலாளர், மின் சக்தி பொறியியலாளர், தொழில்நுட்ப அதிகாரி.",
                subServices: [
                    {
                        code: "5",
                        name: "நிர்மாணக் கட்டிடங்களின் தரச்சான்றிதழ் வழங்குதல்",
                        docs: [
                            "தொடர்புடைய நிறுவனத்தின் முறையான வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்",
                            "திணைக்களத்தால் வேண்டப்படும் தகவல்கள் மற்றும் ஆவணங்கள் வழங்கப்பட்டிருத்தல்"
                        ],
                        standard: "03 வாரங்கள்",
                        laws: "-"
                    }
                ]
            },
            {
                no: "6",
                title: "சிவில் பொறியியலாளர்களின் தொழில் தகைமை பெற்றுக்கொள்ளத் தேவையான பயிற்சி வழங்குதல்.",
                officers: "மேலதிக பணிப்பாளர், பிரதம பொறியியலாளர் (கட்டமைப்பு வடிவமைப்பு மற்றும் ஏனைய).",
                subServices: [
                    {
                        code: "6",
                        name: "சிவில் பொறியியலாளர் தொழில் தகைமைப் பயிற்சி",
                        docs: [
                            "வெற்றிடம் காணப்படல்",
                            "வேண்டுகோளினைப் பிரதம செயலாளரினால் அனுமதித்திருத்தல்"
                        ],
                        standard: "IESL தேவைக்கு அமைய",
                        laws: "-"
                    }
                ]
            },
            {
                no: "7",
                title: "பல்கலைக்கழகம், தொழில்நுட்பக் கல்லூரி மற்றும் ஏனைய அரசினால் ஏற்றுக்கொள்ளப்பட்ட தொழில்நுட்பக் கல்லூரி கற்கை நெறியில் ஈடுபட்டுள்ளவர்களுக்கு நிர்மாணத் துறையில் செயன்முறைப் பயிற்சி வழங்குதல்.",
                officers: "மேலதிக பணிப்பாளர், பிரதம பொறியியலாளர், பிரதேச பொறியியலாளர், பிரதம கட்டிட வடிவமைப்பாளர், மின் சக்தி பொறியியலாளர், தலைமையகப் பொறியியலாளர், தொழில்நுட்ப அதிகாரி.",
                subServices: [
                    {
                        code: "7",
                        name: "நிர்மாணத் துறையில் செயன்முறைப் பயிற்சி",
                        docs: [
                            "அங்கீகரிக்கப்பட்ட நிறுவனத்தினால் வேண்டுகோள் கிடைக்கப்பெற்று இருத்தல்",
                            "அமைச்சு செயலாளரினால் பயிற்சியாளருக்கு முறையான நியமனக் கடிதம் வழங்கப்பட்டிருத்தல்"
                        ],
                        standard: "நிறுவனத்தின் வேண்டுதலுக்கு அமைய",
                        laws: "-"
                    }
                ]
            },
            {
                no: "8",
                title: "2016 ஆம் ஆண்டின் 12 ஆம் இலக்க தகவல் அறிந்துகொள்ளும் உரிமைச் சட்டத்திற்கு அமைய தகவல் வழங்குதல்.",
                officers: "பெயர் குறிப்பிடப்பட்ட அதிகாரி, தகவல் அதிகாரி.",
                subServices: [
                    {
                        code: "8",
                        name: "தகவல் அறியும் உரிமைச் சட்டத்தின் கீழ் தகவல் வழங்குதல்",
                        docs: [
                            "RTI - 01 படிவத்தில் வேண்டுகோள் முன்வைக்கப்பட்டிருத்தல்",
                            "வேண்டப்படும் தகவல்கள் திணைக்களத்தில் வைத்திருத்தல் மற்றும் தகவல் அறியும் உரிமைச் சட்டத்திற்கு அமைய தகவல் வழங்குவதில் தடைகள் காணப்படாமை"
                        ],
                        standard: "தகவல்கள் வழங்கத் தீர்மானிக்கப்பட்ட திகதியிலிருந்து 14 கடமை நாட்கள்",
                        laws: "2016 ஆம் ஆண்டின் 12 ஆம் இலக்க தகவல் அறியும் உரிமைச் சட்டம்"
                    }
                ]
            }
        ],
        finalPage: {
            expectationTitle: "எமது எதிர்பார்ப்பு",
            expectationText: "எமது நிறுவனத்தில் நீங்கள் வைத்துள்ள நம்பிக்கைக்கு எமது நன்றி. எமது சேவைகளுக்கான உங்களது விண்ணப்பங்கள் நியாயமானதும் குறிப்பிட்ட காலத்திலும் மற்றும் சரியான தகவல்களுடனும் முன்வைக்கப்படுமாயின், எம்மிடமிருந்து எதிர்பார்க்கப்படும் மற்றும் எதிர்பார்க்கப்படாத விடயங்கள் தொடர்பான தெளிவான புரிதலின் மூலம் உங்களால் எமக்கு உதவ முடியும் என்பதை அறிவித்துக் கொள்கின்றோம்.",
            standardsTitle: "எமது தரம்",
            standardsItems: [
                "உங்களால் முன்வைக்கப்படும் அனைத்து எழுத்து வடிவிலான வேண்டுகோளுக்கும் எமது நடவடிக்கைகள் வழங்கப்பட்ட காலத்தில் பெற்றுக்கொடுக்க நாம் கட்டுப்பட்டுள்ளோம்.",
                "உங்களுடைய வேண்டுகோளுடன் வேண்டப்படும் தகவல்கள், எழுத்து வடிவிலான ஆவணங்கள் மற்றும் கட்டணங்கள் முன்வைக்கப்பட்டுள்ளபோது, தேவைப்படும் சேவை எம்மால் வழங்கப்பட்ட காலத்தில் பெற்றுக்கொடுக்க நாம் கட்டுப்பட்டுள்ளோம்.",
                "இறுதி முடிவு தாமதமடைதல் அல்லது கட்டாய தாமதச் சந்தர்ப்பங்களில் அல்லது பிரச்சினைக்குரிய சந்தர்ப்பங்களில் அதற்கான காரணம் அறிவிக்கப்படும்."
            ],
            complaintsTitle: "முறையீடு மற்றும் உதவி வழங்கும் நடைமுறை",
            complaintsIntro: "எமது நிறுவனத்தின் உத்தியோகத்தர் மூலம் கௌரவமிக்க தேவையான உதவி மற்றும் சேவைகள் பெற்றுத்தரப்படும். மேலே குறிப்பிடப்பட்ட தரம் தொடர்பான உங்களது முறையீடுகள் கீழே பெயர் குறிப்பிடப்பட்டுள்ள அதிகாரிகளிடம் ஒப்படைக்கவும்.",
            complaintOfficers: [
                {
                    role: "மேலதிக பணிப்பாளர்",
                    address: "2ஆம் மாடி, மிஹிசர, மாகாண கட்டிடத் தொகுதி, குருநாகல்",
                    phone: "037-2233166",
                    fax: "037-2223186",
                    email: "info@engdept.nw.gov.lk"
                },
                {
                    role: "நிருவாக அதிகாரி",
                    address: "2ஆம் மாடி, மிஹிசர, மாகாண கட்டிடத் தொகுதி, குருநாகல்",
                    phone: "037-2222700",
                    fax: "037-2223186",
                    email: "info@engdept.nw.gov.lk"
                }
            ],
            suggestionsIntro: "உங்களால் முன்வைக்கப்படும் கருத்துக்களை நாம் மகிழ்ச்சியுடன் பெற்றுக்கொள்வோம்.",
            suggestionsPoints: [
                "அ. இந்தச் சாசனத்தில் உள்ளடக்கப்பட்டுள்ள விடயங்கள் தொடர்பாக உங்களது கருத்துக்களை வழங்க அல்லது ஆலோசனைகளைப் பகிர நீங்கள் காட்டும் ஆர்வத்தை உள்ளடக்கிய விபரங்களை info@engdept.nw.gov.lk எமது மின்னஞ்சல் முகவரிக்கு அனுப்பி வைக்கவும்.",
                "ஆ. குடிமக்கள் சாசனம் எம்மால் வழங்கப்படும் சேவைகளின் தரத்தினை மேம்படுத்த நீங்களும் எம்முடன் ஒன்றிணைந்த ஒத்துழைப்பாகும். உங்களுக்குப் பெற்றுத்தரப்படும் சேவை மேலும் மேம்படுத்த கீழே குறிப்பிடப்பட்டுள்ள தொலைபேசி இலக்கங்களின் ஊடாக தகவல்களை வழங்கி உங்களால் உதவி செய்ய முடியும்."
            ],
            commitmentBanner: "சாசனத்தின் கீழ் பெற்றுத்தரப்படும் சேவைகள் அடிக்கடி திருத்தியமைக்கப்பட்டு மற்றும் மேம்படுத்த நாம் கட்டுப்பட்டுள்ளோம்!",
            director: {
                role: "மாகாண பொறியியல் பணிப்பாளர்",
                address: "2ஆம் மாடி, மிஹிசர, மாகாண சபை கட்டிடத் தொகுதி, குருநாகல்",
                phone: "037-2233167",
                fax: "037-2223186",
                email: "info@engdept.nw.gov.lk"
            }
        }
    }
};
