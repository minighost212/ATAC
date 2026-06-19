// Dữ liệu cho Modal Mại Dâm
const prostitutionData = {
    // Thông tin chung
    title: "Mại Dâm",


    // Tabs của modal
    tabs: [
        {
            id: "prevention",
            title: "",
            icon: "fas fa-shield-alt"
        },
        {
            id: "support",
            title: "Hỗ Trợ Nạn Nhân",
            icon: "fas fa-hands-helping"
        },
        {
            id: "education",
            title: "Giáo Dục Cộng Đồng",
            icon: "fas fa-chalkboard-teacher"
        },
        {
            id: "forms",
            title: "Các Hình Thức",
            icon: "fas fa-list-alt"
        },
        {
            id: "effects",
            title: "Tác Hại",
            icon: "fas fa-exclamation-triangle"
        },

    ],

    // Phần Prevention - Nhận biết và phòng tránh
    prevention: {
        warningSignsTitle: "Dấu Hiệu Nhận Biết",
        warningSignsDescription: "Việc nhận biết các dấu hiệu cảnh báo sớm về mại dâm và buôn bán người là rất quan trọng để bảo vệ bản thân và người thân. Dưới đây là những dấu hiệu đáng chú ý:",
        warningSignsList: [
            "Lời mời làm việc với mức lương cao bất thường mà không yêu cầu kinh nghiệm hoặc bằng cấp",
            "Người lạ tặng quà đắt tiền hoặc có những yêu cầu bất thường",
            "Cơ hội đi du lịch hoặc làm việc ở nước ngoài với ít thông tin chi tiết",
            "Yêu cầu cung cấp ảnh cá nhân có tính chất riêng tư",
            "Tìm cách kiểm soát các hoạt động cá nhân và giao tiếp xã hội",
            "Ngôn ngữ ẩn ý trong các bài đăng tuyển dụng hoặc tin nhắn"
        ],

        preventionTitle: "Biện Pháp Phòng Tránh",
        preventionDescription: "Bảo vệ bản thân và người thân khỏi mại dâm và buôn bán người thông qua các biện pháp phòng ngừa tích cực:",
        preventionDontList: [
            "Chia sẻ thông tin cá nhân với người lạ trên mạng xã hội",
            "Chấp nhận lời mời làm việc từ những nguồn không rõ ràng",
            "Đi gặp người lạ một mình mà không thông báo cho ai",
            "Chuyển tiền hoặc giấy tờ cá nhân cho người không quen biết"
        ],
        preventionDoList: [
            "Nghiên cứu kỹ về công việc và đơn vị tuyển dụng trước khi ứng tuyển",
            "Thông báo cho gia đình hoặc bạn bè khi đi gặp người lạ",
            "Đặt câu hỏi chi tiết khi có lời mời làm việc cao bất thường",
            "Hoài nghi với các cơ hội \"quá tốt để là sự thật\""
        ],
        preventionNote: "Hãy luôn nhớ rằng, nếu một lời đề nghị nghe quá tốt để là sự thật, thì có thể nó không phải sự thật. Luôn cẩn trọng và bảo vệ bản thân là ưu tiên hàng đầu.",

        onlineSafetyTitle: "An Toàn Trên Mạng",
        onlineSafetyDescription: "Mạng internet là nơi phổ biến nhất để tội phạm tìm kiếm nạn nhân tiềm năng. Bảo vệ bản thân khi online với các biện pháp sau:",
        onlineSafetyList: [
            "Không chấp nhận kết bạn từ người lạ trên mạng xã hội",
            "Thận trọng với những người tạo cảm giác thân thiết quá nhanh",
            "Không chia sẻ thông tin cá nhân, hình ảnh riêng tư trên không gian mạng",
            "Cài đặt quyền riêng tư cho các tài khoản mạng xã hội",
            "Nói chuyện với cha mẹ hoặc người lớn đáng tin cậy về các mối quan hệ online"
        ],
        onlineSafetyImages: {
            unsafeImage: "https://cdn.pixabay.com/photo/2017/07/31/11/46/laptop-2557586_1280.jpg",
            safeImage: "https://cdn.pixabay.com/photo/2018/03/22/10/55/training-course-3250007_1280.jpg"
        }
    },

    // Quiz phần prevention
    quiz: {
        question: "Đâu là dấu hiệu cảnh báo về mại dâm trá hình?",
        options: [
            { text: "A. Được giới thiệu công việc từ một người quen lâu năm", correct: false },
            { text: "B. Được hứa hẹn công việc lương cao mà không cần bằng cấp", correct: true },
            { text: "C. Được mời tham gia khóa học có học phí thấp", correct: false },
            { text: "D. Được giới thiệu công việc tại một công ty có địa chỉ rõ ràng", correct: false }
        ],
        feedback: "Đúng! Lời mời làm việc với mức lương cao bất thường mà không yêu cầu bằng cấp hay kinh nghiệm thường là dấu hiệu cảnh báo của hoạt động mại dâm trá hình hoặc buôn người."
    },

    // Phần Support - Hỗ trợ nạn nhân
    support: {
        emergencyTitle: "Hành Động Khi Bị Xâm Hại",
        emergencyDescription: "Nếu bạn hoặc người thân đã trở thành nạn nhân của xâm hại tình dục hoặc cưỡng bức mại dâm, việc hành động nhanh chóng và đúng cách rất quan trọng:",
        emergencySteps: [
            {
                title: "Đảm Bảo An Toàn",
                description: "Rời khỏi tình huống nguy hiểm càng sớm càng tốt. Tìm đến nơi an toàn và liên hệ với người bạn tin tưởng."
            },
            {
                title: "Báo Cáo Ngay",
                description: "Gọi đường dây nóng 111 hoặc đến đồn công an gần nhất để báo cáo sự việc. Không tắm rửa hoặc thay quần áo để bảo toàn bằng chứng."
            },
            {
                title: "Tìm Kiếm Chăm Sóc Y Tế",
                description: "Đến cơ sở y tế để được kiểm tra sức khỏe, điều trị vết thương, phòng ngừa bệnh lây truyền và mang thai ngoài ý muốn."
            },
            {
                title: "Nhận Hỗ Trợ Tâm Lý",
                description: "Liên hệ với các tổ chức hỗ trợ nạn nhân để được tư vấn tâm lý và hỗ trợ phục hồi. Đừng giữ mọi thứ trong lòng một mình."
            }
        ]
    },

    // Phần Education - Giáo dục cộng đồng
    education: {
        understandingTitle: "Hiểu Về Mại Dâm",
        understandingDescription: "Mại dâm không chỉ là một tệ nạn xã hội mà còn là một vấn đề vi phạm nhân quyền nghiêm trọng, gây ra nhiều hậu quả cho cá nhân và xã hội:",

        mythsFacts: [
            {
                myth: "Mại dâm là lựa chọn tự nguyện và nghề nghiệp như mọi nghề khác.",
                fact: "Phần lớn người trong mại dâm bị ép buộc bởi hoàn cảnh, nghèo đói, bị buôn bán hoặc lừa gạt. Nhiều người là nạn nhân của bạo lực và bóc lột."
            },
            {
                myth: "Mại dâm chỉ ảnh hưởng đến những người trực tiếp tham gia.",
                fact: "Mại dâm gây hại cho cả cộng đồng: tăng tội phạm buôn người, bệnh lây truyền qua đường tình dục, bạo lực và xâm hại, tạo gánh nặng cho hệ thống y tế và an sinh xã hội."
            }
        ],

        hopefulStoriesTitle: "Câu Chuyện Hy Vọng",
        hopefulStoriesDescription: "Những câu chuyện thực tế về người đã vượt qua khó khăn và tìm lại cuộc sống bình thường:"
    },

    // Testimonials
    testimonials: [
        {
            name: "H.T.M (đã được ẩn danh)",
            age: "24 tuổi, đã được cứu hộ và phục hồi",
            avatar: "https://randomuser.me/api/portraits/women/42.jpg",
            story: "Tôi đã bị lừa bán qua biên giới với lời hứa về một công việc tốt. Sau 2 năm trong địa ngục, tôi được một tổ chức phi chính phủ giải cứu. Giờ đây tôi đã có công việc ổn định và đang giúp đỡ những người khác tránh khỏi số phận như tôi."
        },
        {
            name: "N.T.H (ẩn danh)",
            age: "22 tuổi, từng là nạn nhân",
            avatar: "https://randomuser.me/api/portraits/women/65.jpg",
            story: "Tôi đã bị bạn trai dụ dỗ và đưa vào con đường mại dâm. May mắn là tôi đã được giúp đỡ thoát ra và bắt đầu lại. Nếu bạn đang gặp khó khăn, hãy tìm kiếm sự giúp đỡ - luôn có người sẵn sàng hỗ trợ bạn!"
        }
    ],

    // Các hình thức mại dâm
    forms: {
        title: "Các Hình Thức Mại Dâm",
        description: "Mại dâm tồn tại dưới nhiều hình thức khác nhau, mỗi hình thức đều có những rủi ro và hậu quả riêng:",
        types: [
            {
                title: "Mại dâm truyền thống",
                description: "Hoạt động mại dâm diễn ra tại các cơ sở được ngụy trang như quán bar, nhà nghỉ, karaoke, massage, hoặc tại đường phố.",
                image: "https://cdn.pixabay.com/photo/2020/05/06/12/21/city-5136344_1280.jpg",
                flipIcon: "fas fa-info-circle",
                stats: "Chiếm gần 45% hoạt động mại dâm",
                details: "Hình thức này thường diễn ra công khai và dễ bị phát hiện.",
                identifiers: [
                    "Cơ sở ngụy trang với hoạt động massage, karaoke",
                    "Các cô gái phục vụ mặc trang phục hở hang",
                    "Thường có hệ thống 'má mì' quản lý"
                ]
            },
            {
                title: "Mại dâm online",
                description: "Tăng nhanh trong những năm gần đây, chiếm khoảng 25% hoạt động mại dâm.",
                image: "https://cdn.pixabay.com/photo/2016/11/23/15/48/audience-1853662_1280.jpg",
                flipIcon: "fas fa-laptop",
                stats: "25% hoạt động mại dâm",
                details: "Hoạt động qua mạng xã hội, app hẹn hò, website.",
                identifiers: [
                    "Quảng cáo trá hình trên mạng xã hội",
                    "Sử dụng app hẹn hò để tiếp cận khách",
                    "Trao đổi thông tin và giao dịch qua tin nhắn"
                ]
            },
            {
                title: "Mại dâm trá hình",
                description: "Chiếm gần 45% hoạt động mại dâm, khó phát hiện và xử lý.",
                image: "https://cdn.pixabay.com/photo/2018/04/03/20/22/woman-3287956_1280.jpg",
                flipIcon: "fas fa-user-secret",
                stats: "45% hoạt động mại dâm",
                details: "Ngụy trang dưới hình thức công việc chính đáng.",
                identifiers: [
                    "Quảng cáo tuyển dụng với mức lương cao",
                    "Yêu cầu bất thường về ngoại hình",
                    "Không rõ ràng về bản chất công việc"
                ]
            }
        ]
    },

    // Tác hại của mại dâm
    effects: {
        title: "Tác Hại Của Mại Dâm",
        description: "Mại dâm gây ra những tác hại nghiêm trọng cho cá nhân và xã hội:",

        personalEffects: {
            title: "Tác Hại Cá Nhân",
            image: "https://cdn.pixabay.com/photo/2019/02/06/14/07/man-3979593_1280.jpg",
            effects: [
                "Tổn thương tâm lý nghiêm trọng, trầm cảm",
                "Nhiễm HIV/AIDS và các bệnh lây truyền qua đường tình dục",
                "Bị bạo lực, đe dọa từ kẻ buôn người",
                "Mất khả năng hòa nhập trở lại xã hội",
                "Tổn hại sức khỏe sinh sản"
            ]
        },

        familyEffects: {
            title: "Tác Hại Gia Đình",
            image: "https://cdn.pixabay.com/photo/2017/07/31/21/04/people-2561053_1280.jpg",
            effects: [
                "Gia đình bị kỳ thị, xa lánh",
                "Trẻ em bị ảnh hưởng tâm lý, học tập",
                "Quan hệ vợ chồng, gia đình đổ vỡ",
                "Tổn hại danh tiếng, địa vị xã hội",
                "Gánh nặng kinh tế cho gia đình"
            ]
        },

        socialEffects: {
            title: "Tác Hại Xã Hội",
            image: "https://cdn.pixabay.com/photo/2016/11/29/06/18/adult-1867743_1280.jpg",
            effects: [
                "Tăng tệ nạn xã hội, tội phạm",
                "Làm suy thoái đạo đức xã hội",
                "Tăng nguy cơ buôn bán người",
                "Gây áp lực lên hệ thống y tế",
                "Ảnh hưởng đến an ninh trật tự"
            ]
        }
    },

    // Pháp luật về mại dâm
    legal: {
        title: "Khung Pháp Lý Về Mại Dâm",
        description: "Pháp luật Việt Nam nghiêm cấm hoạt động mại dâm và có các quy định xử phạt nghiêm khắc:",

        laws: [
            {
                title: "Luật Phòng chống mại dâm 2018",
                description: "Quy định về phòng ngừa, phát hiện, xử lý mại dâm và hỗ trợ nạn nhân",
                details: "Luật này quy định các biện pháp phòng ngừa, phát hiện, xử lý vi phạm pháp luật về mại dâm; quyền và nghĩa vụ của cơ quan, tổ chức, cá nhân trong việc phòng, chống mại dâm."
            },
            {
                title: "Bộ luật Hình sự 2017",
                description: "Quy định tội danh và mức phạt đối với các hành vi liên quan đến mại dâm",
                details: "Bộ luật này quy định các tội danh như tội tổ chức mại dâm, tội môi giới mại dâm, tội cưỡng ép mại dâm và mức phạt tương ứng."
            },
            {
                title: "Nghị định 167/2013/NĐ-CP",
                description: "Quy định xử phạt vi phạm hành chính trong lĩnh vực an ninh trật tự",
                details: "Nghị định này quy định mức phạt tiền và biện pháp xử lý bổ sung đối với các vi phạm hành chính về mại dâm."
            }
        ],

        penalties: [
            {
                crime: "Tổ chức mại dâm",
                penalty: "Phạt tù từ 2-7 năm",
                icon: "fas fa-gavel"
            },
            {
                crime: "Môi giới mại dâm",
                penalty: "Phạt tù từ 6 tháng - 3 năm",
                icon: "fas fa-handshake"
            },
            {
                crime: "Cưỡng ép mại dâm",
                penalty: "Phạt tù từ 2-7 năm",
                icon: "fas fa-hand-paper"
            },
            {
                crime: "Mại dâm",
                penalty: "Phạt cảnh cáo hoặc phạt tiền",
                icon: "fas fa-exclamation-triangle"
            }
        ],

        legalSupport: [
            {
                title: "Tư vấn pháp luật miễn phí",
                description: "Cung cấp thông tin về quyền lợi và nghĩa vụ pháp lý",
                icon: "fas fa-balance-scale",
                contact: "Hotline: 1900-6179"
            },
            {
                title: "Hỗ trợ tố giác tố cáo",
                description: "Hướng dẫn thủ tục tố giác tố cáo tội phạm",
                icon: "fas fa-file-alt",
                contact: "Cổng thông tin điện tử Bộ Công an"
            },
            {
                title: "Bảo vệ người tố giác",
                description: "Đảm bảo an toàn cho người tố giác tội phạm",
                icon: "fas fa-shield-alt",
                contact: "Liên hệ cơ quan điều tra"
            }
        ],

        faq: [
            {
                question: "Tôi có thể tố giác hoạt động mại dâm như thế nào?",
                answer: "Bạn có thể tố giác qua đường dây nóng 113, đến cơ quan công an hoặc thông qua cổng thông tin điện tử của Bộ Công an. Danh tính người tố giác sẽ được bảo mật."
            },
            {
                question: "Người mại dâm có bị xử lý hình sự không?",
                answer: "Theo pháp luật hiện hành, người mại dâm chỉ bị xử phạt vi phạm hành chính (cảnh cáo hoặc phạt tiền). Tuy nhiên, nếu có hành vi khác như truyền bá HIV/AIDS sẽ bị xử lý hình sự."
            },
            {
                question: "Làm thế nào để báo cáo nếu tôi biết ai đó bị cưỡng ép mại dâm?",
                answer: "Hãy gọi ngay 113 hoặc 111 để báo cáo. Đây là tình huống khẩn cấp cần can thiệp ngay lập tức để bảo vệ nạn nhân."
            }
        ]
    },

    // Statistics
    statistics: [
        {
            value: "78%",
            label: "Nạn nhân bị ép buộc",
            icon: "fas fa-chart-line"
        },
        {
            value: "45%",
            label: "Dưới 25 tuổi",
            icon: "fas fa-users"
        },
        {
            value: "23%",
            label: "Từ vùng nông thôn",
            icon: "fas fa-map-marker-alt"
        },
        {
            value: "67%",
            label: "Nhiễm bệnh lây truyền",
            icon: "fas fa-heartbeat"
        }
    ],

    // Deprecated - sẽ được xóa trong phiên bản tiếp theo
    forms: [
        {
            title: "Mại dâm truyền thống",
            description: "Hoạt động mại dâm diễn ra tại các cơ sở được ngụy trang như quán bar, nhà nghỉ, karaoke, massage, hoặc tại đường phố.",
            risks: "Dễ bị bắt giữ, phạt tiền, nhiễm bệnh, bị bạo lực.",
            icon: "fa-hotel",
            examples: "Đường phố, quán karaoke, nhà nghỉ, massage, quán bar",
            statistics: "Chiếm khoảng 60% hoạt động mại dâm tại Việt Nam",
            locations: "Phổ biến tại các thành phố lớn, khu du lịch, khu công nghiệp",
            identifiers: [
                "Trang phục gợi cảm, thường đứng một chỗ hoặc đi lại ở những khu vực nhất định",
                "Tiếp cận khách du lịch hoặc người lạ để mời gọi",
                "Các cơ sở dịch vụ hoạt động đến khuya với biển hiệu mờ ám",
                "Nhân viên massage hoặc tiếp viên chủ động gợi ý dịch vụ 'đặc biệt'"
            ]
        },
        {
            title: "Mại dâm online",
            description: "Sử dụng internet, ứng dụng hẹn hò, mạng xã hội để kết nối với khách hàng tiềm năng.",
            risks: "Khó kiểm soát, nguy cơ bị đánh cắp dữ liệu cá nhân, tống tiền, lừa đảo.",
            icon: "fa-laptop",
            examples: "Trang web, ứng dụng hẹn hò, nhóm kín trên mạng xã hội, dịch vụ 'sugar dating'",
            statistics: "Tăng nhanh trong những năm gần đây, chiếm khoảng 25% hoạt động mại dâm",
            locations: "Không giới hạn địa lý, phổ biến trong giới trẻ và người sử dụng internet thường xuyên",
            identifiers: [
                "Hồ sơ trực tuyến với hình ảnh gợi cảm và mô tả mập mờ",
                "Sử dụng các mã từ ngữ đặc biệt (SP, 'gặp gỡ thân thiết', 'hỗ trợ tài chính')",
                "Quảng cáo dịch vụ 'người mẫu', 'hoa khôi', 'người đồng hành'",
                "Yêu cầu thanh toán trước qua ví điện tử hoặc tiền ảo"
            ]
        },
        {
            title: "Mại dâm trá hình",
            description: "Được ngụy trang dưới dạng dịch vụ massage, karaoke, nhà hàng, bar, hoặc các hình thức giải trí khác.",
            risks: "Nhiều người có thể vô tình tham gia hoặc hỗ trợ hoạt động mại dâm mà không biết.",
            icon: "fa-mask",
            examples: "Tiệm massage 'trọn gói', nhà hàng có 'dịch vụ đặc biệt', quán karaoke kèm 'dịch vụ thêm'",
            statistics: "Chiếm gần 45% hoạt động mại dâm, khó phát hiện và xử lý",
            locations: "Phổ biến tại trung tâm thành phố, khu vực sầm uất, khu du lịch",
            identifiers: [
                "Cơ sở kinh doanh có phòng riêng tư, thường không minh bạch về bảng giá",
                "Nhân viên trang điểm đậm, mặc trang phục gợi cảm không phù hợp với tính chất công việc",
                "Quảng cáo 'nhân viên trẻ đẹp', 'phục vụ tận tình', 'làm hài lòng mọi yêu cầu'",
                "Hoạt động chủ yếu vào buổi tối, có dịch vụ đưa đón khách kín đáo"
            ]
        },
        {
            title: "Buôn bán người",
            description: "Nạn nhân bị lừa gạt, ép buộc, bắt cóc và buôn bán với mục đích bóc lột tình dục.",
            risks: "Vi phạm nhân quyền nghiêm trọng, mất tự do, nguy hiểm tính mạng, khó thoát ra.",
            icon: "fa-people-arrows",
            examples: "Lừa việc làm ở nước ngoài, hứa hẹn lương cao, đưa sang biên giới",
            statistics: "Ước tính có hàng nghìn người Việt Nam bị buôn bán mỗi năm vì mục đích tình dục",
            locations: "Từ nông thôn đến các nước láng giềng như Trung Quốc, Campuchia, Malaysia",
            identifiers: [
                "Lời mời làm việc với mức lương cao bất thường mà không yêu cầu bằng cấp, kinh nghiệm",
                "Đối tượng thu giữ giấy tờ tùy thân (hộ chiếu, CMND) của nạn nhân",
                "Nạn nhân bị cô lập, hạn chế liên lạc với gia đình và bên ngoài",
                "Thường nhắm vào người nghèo, học vấn thấp, người dân tộc thiểu số, phụ nữ trẻ"
            ]
        },
        {
            title: "Du lịch tình dục",
            description: "Khách du lịch đến một địa điểm với mục đích chính là tìm kiếm dịch vụ mại dâm.",
            risks: "Góp phần vào việc phát triển ngành công nghiệp bóc lột tình dục, đặc biệt với trẻ em và phụ nữ.",
            icon: "fa-plane",
            examples: "Tour du lịch kèm 'dịch vụ người lớn', 'club đặc biệt', 'dịch vụ massage cao cấp'",
            statistics: "Đóng góp khoảng 10-15% trong tổng số hoạt động mại dâm tại các khu du lịch lớn",
            locations: "Các thành phố du lịch lớn như Đà Nẵng, Nha Trang, Phú Quốc, Hà Nội, TP.HCM",
            identifiers: [
                "Quảng cáo du lịch với hình ảnh gợi cảm và lời mời 'trải nghiệm đêm'",
                "Hướng dẫn viên địa phương đề xuất dịch vụ 'giải trí người lớn'",
                "Chuyên phục vụ khách nước ngoài, thường có người môi giới nói nhiều thứ tiếng",
                "Hoạt động theo mùa du lịch, tập trung vào các kỳ nghỉ lễ, festival"
            ]
        },
        {
            title: "Mại dâm trẻ vị thành niên",
            description: "Bóc lột tình dục trẻ em dưới 18 tuổi, một trong những hình thức nghiêm trọng nhất của nạn mại dâm.",
            risks: "Vi phạm nghiêm trọng pháp luật, để lại sang chấn tâm lý lâu dài cho nạn nhân, hủy hoại tương lai trẻ em.",
            icon: "fa-child",
            examples: "Trẻ em đường phố, trẻ bị lừa gạt hoặc ép buộc, nạn nhân mua bán người",
            statistics: "Ước tính có hàng nghìn trẻ em là nạn nhân của bóc lột tình dục tại Việt Nam",
            locations: "Các khu vực đô thị lớn, khu du lịch, khu vực biên giới",
            identifiers: [
                "Trẻ em/thanh thiếu niên có biểu hiện sợ hãi, mệt mỏi, có dấu hiệu bị lạm dụng",
                "Có người lớn đi kèm, kiểm soát và nói thay trẻ trong mọi tình huống",
                "Trẻ có tiền, quần áo, đồ điện tử đắt tiền không phù hợp với hoàn cảnh",
                "Thường bị đưa đến các địa điểm biệt lập, khách sạn cao cấp, nhà nghỉ vắng vẻ"
            ]
        }
    ],

    // Tác hại của mại dâm
    effects: {
        physical: [
            "Nhiễm các bệnh lây qua đường tình dục: HIV/AIDS, HPV, lậu, giang mai, viêm gan B, C",
            "Chấn thương thể chất do bạo lực, ép buộc quan hệ tình dục",
            "Nghiện ma túy, rượu và các chất kích thích khác để đối phó với thực tế",
            "Suy nhược cơ thể do làm việc quá sức, thiếu nghỉ ngơi, dinh dưỡng kém",
            "Mang thai ngoài ý muốn, phá thai không an toàn"
        ],
        mental: [
            "Trầm cảm, lo âu, căng thẳng và rối loạn tâm lý",
            "Rối loạn căng thẳng sau sang chấn (PTSD)",
            "Tự ti, mặc cảm, tự kỳ thị bản thân",
            "Ý định tự tử, tự làm hại bản thân",
            "Khó khăn trong việc xây dựng các mối quan hệ lành mạnh"
        ],
        social: [
            "Kỳ thị, phân biệt đối xử từ xã hội",
            "Khó hòa nhập cộng đồng sau khi thoát khỏi mại dâm",
            "Mất cơ hội học tập, việc làm chính thức",
            "Bị cô lập khỏi gia đình, bạn bè",
            "Khó khăn khi tìm kiếm sự hỗ trợ pháp lý, y tế do sợ bị kỳ thị"
        ],
        economic: [
            "Thu nhập không ổn định, thường bị bóc lột phần lớn tiền kiếm được",
            "Thiếu bảo hiểm xã hội, bảo hiểm y tế",
            "Không có hợp đồng lao động, quyền lợi người lao động",
            "Khó tích lũy tài sản và đầu tư cho tương lai",
            "Khó tiếp cận các dịch vụ tài chính chính thức như vay vốn ngân hàng"
        ]
    },

    // Quan điểm pháp luật Việt Nam
    legalPerspective: {
        laws: [
            {
                title: "Bộ luật Hình sự 2015, sửa đổi 2017",
                content: "Không hình sự hóa người bán dâm, nhưng xử phạt hành chính. Nghiêm cấm và xử lý hình sự đối với các hành vi môi giới mại dâm, tổ chức mại dâm, cưỡng bức mại dâm, mua dâm người dưới 18 tuổi."
            },
            {
                title: "Nghị định 167/2013/NĐ-CP",
                content: "Quy định xử phạt vi phạm hành chính trong lĩnh vực an ninh, trật tự, an toàn xã hội. Người bán dâm có thể bị phạt tiền từ 100.000 đến 300.000 đồng; tái phạm có thể bị phạt từ 300.000 đến 500.000 đồng."
            },
            {
                title: "Luật Phòng, chống mua bán người 2011",
                content: "Quy định các biện pháp phòng ngừa, phát hiện, xử lý hành vi mua bán người, bao gồm cả trường hợp mua bán người vì mục đích tình dục."
            }
        ],
        penalties: {
            buyers: "Người mua dâm bị phạt hành chính từ 500.000 đến 1.000.000 đồng; mua dâm người dưới 18 tuổi bị truy cứu trách nhiệm hình sự với hình phạt lên đến 15 năm tù.",
            organizers: "Người tổ chức mại dâm có thể bị phạt tù từ 5 đến 20 năm, tùy theo mức độ nghiêm trọng và số lượng người bị hại.",
            brokers: "Người môi giới mại dâm có thể bị phạt tù từ 6 tháng đến 15 năm.",
            coercers: "Người cưỡng bức mại dâm có thể bị phạt tù từ 3 đến 20 năm."
        },
        perspective: "Việt Nam theo đuổi chính sách không hình sự hóa người bán dâm mà hướng tới hỗ trợ họ hòa nhập cộng đồng, nhưng nghiêm trị các đối tượng tổ chức, môi giới, cưỡng bức mại dâm. Đây là cách tiếp cận nhân đạo nhằm bảo vệ nạn nhân và trừng phạt những kẻ bóc lột."
    },

    // Câu trả lời cho câu hỏi thường gặp
    faqs: [
        {
            question: "Làm thế nào để nhận biết nạn nhân của mại dâm và buôn người?",
            answer: "Nạn nhân thường có biểu hiện sợ hãi, bị hạn chế tự do đi lại, dấu hiệu bị lạm dụng thể chất, không có giấy tờ tùy thân, không biết địa chỉ nơi mình đang ở, hoặc sống trong điều kiện tồi tàn."
        },
        {
            question: "Nên làm gì nếu nghi ngờ có hoạt động mại dâm hoặc buôn người?",
            answer: "Báo ngay cho cơ quan công an, gọi đường dây nóng tố giác tội phạm 113 hoặc đường dây nóng phòng chống mua bán người 111. Không nên tự mình can thiệp để tránh nguy hiểm."
        },
        {
            question: "Làm thế nào để giúp đỡ người muốn thoát khỏi mại dâm?",
            answer: "Kết nối họ với các tổ chức hỗ trợ chuyên nghiệp, cung cấp thông tin về các dịch vụ y tế, tâm lý, pháp lý, đào tạo nghề và tạo điều kiện cho họ hòa nhập cộng đồng mà không bị kỳ thị."
        },
        {
            question: "Tại sao nhiều nạn nhân không thoát khỏi mại dâm dù có cơ hội?",
            answer: "Có nhiều lý do: sợ hãi các mối đe dọa, bị lệ thuộc về kinh tế, nghiện ma túy, cảm thấy tuyệt vọng, xấu hổ, thiếu hệ thống hỗ trợ ổn định hoặc sợ bị kỳ thị khi trở về cộng đồng."
        }
    ],

    // Các số liệu thống kê
    statistics: [
        {
            value: "96%",
            label: "Người trong mại dâm muốn thoát ra nhưng không có phương tiện",
            icon: "fa-door-open"
        },
        {
            value: "89%",
            label: "Người trong mại dâm đã từng bị bạo lực thể chất hoặc tình dục",
            icon: "fa-hand-fist"
        },
        {
            value: "78%",
            label: "Người trong mại dâm bị trầm cảm, lo âu hoặc PTSD",
            icon: "fa-brain"
        },
        {
            value: "68%",
            label: "Người trong mại dâm có vấn đề về sức khỏe mạn tính",
            icon: "fa-heart-pulse"
        }
    ],

    // Tổ chức hỗ trợ
    supportOrganizations: [
        {
            name: "Tổ chức Bảo vệ Trẻ em Việt Nam",
            description: "Tổ chức phi chính phủ chuyên hỗ trợ trẻ em bị buôn bán, bóc lột tình dục",
            phone: "024.3943.2129",
            website: "https://www.childprotection.vn",
            services: ["Tư vấn tâm lý", "Hỗ trợ pháp lý", "Nhà tạm lánh", "Đào tạo nghề"]
        },
        {
            name: "Trung tâm Hỗ trợ Nạn nhân Bạo lực Giới",
            description: "Hỗ trợ toàn diện cho nạn nhân bạo lực giới và mại dâm cưỡng bức",
            phone: "1900.0011",
            website: "https://www.gendervictim.org.vn",
            services: ["Đường dây nóng 24/7", "Tư vấn pháp lý", "Hỗ trợ y tế", "Phục hồi chức năng"]
        },
        {
            name: "Quỹ Hỗ trợ Nạn nhân Buôn bán Người",
            description: "Hỗ trợ tài chính và tâm lý cho nạn nhân buôn bán người",
            phone: "024.3733.8167",
            website: "https://www.antitrafficking.vn",
            services: ["Hỗ trợ tài chính", "Tái hòa nhập cộng đồng", "Đào tạo nghề", "Tìm việc làm"]
        }
    ]
};

// Export để sử dụng trong các file khác
if (typeof module !== 'undefined' && module.exports) {
    module.exports = prostitutionData;
}

// Đảm bảo prostitutionData được access globally
window.prostitutionData = prostitutionData; 