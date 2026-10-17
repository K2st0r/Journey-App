<template>
    <view class="detail-container">
        <!-- 顶部图片轮播 -->
        <view class="swiper-container">
            <swiper 
                class="swiper" 
                :indicator-dots="true" 
                :autoplay="true" 
                :interval="3000" 
                :duration="500"
                indicator-active-color="#FFFFFF"
                indicator-color="rgba(255, 255, 255, 0.5)"
                @change="onSwiperChange"
            >
                <swiper-item v-for="(item, index) in spotDetail.images" :key="index" @tap="previewImage(index)">
                    <image :src="getImageUrl(item)" mode="aspectFill" class="swiper-image" @error="handleImageError(index)"></image>
                </swiper-item>
            </swiper>
            <!-- 添加当前页/总页数指示器 -->
            <view class="swiper-indicator" v-if="spotDetail.images.length > 1">
                {{ currentSwiperIndex + 1 }}/{{ spotDetail.images.length }}
            </view>
        </view>

        <!-- 返回按钮 -->
        <view class="back-btn" :style="{ top: statusBarHeight + 10 + 'px' }" @tap="goBack">
            <uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
        </view>

        <!-- 内容区域 -->
        <view class="content">
            <!-- 基本信息 -->
            <view class="basic-info">
                <view class="title-row">
                    <text class="title">{{ spotDetail.name }}</text>
                    <view class="rating">
                        <uni-icons type="star-filled" size="16" color="#FFB800"></uni-icons>
                        <text>{{ spotDetail.rating }}</text>
                    </view>
                </view>
                <view class="address-row">
                    <uni-icons type="location" size="16" color="#666"></uni-icons>
                    <text>{{ spotDetail.address }}</text>
                </view>
                
                <view class="tag-row">
                    <view class="tag" v-for="(tag, index) in spotDetail.tags" :key="index">
                        {{ tag }}
                    </view>
                </view>

                <!-- 参观信息卡片 -->
                <view class="visit-info-container">
                    <view class="visit-info-wrapper">
                        <!-- 左侧列表框 -->
                        <view class="info-cards-container">
                            <scroll-view class="info-cards-scroll" scroll-x="true" show-scrollbar="false">
                                <view class="info-cards">
                                    <!-- 开放状态卡片 -->
                                    <view class="info-card status-card" @tap="handleStatusCardTap">
                                        <view class="card-row">
                                            <image src="/static/detail/clock.png" class="card-icon"></image>
                                            <text class="card-title">{{ getOpenStatus() }}</text>
                                        </view>
                                        <text class="card-desc">{{ spotDetail.openingHours }}</text>
                                    </view>
                                    
                                    <!-- 票务信息卡片 -->
                                    <view class="info-card ticket-card" @tap="handleTicketCardTap">
                                        <view class="card-row">
                                            <image src="/static/detail/ticket.png" class="card-icon"></image>
                                            <text class="card-title">{{ getTicketStatus() }}</text>
                                        </view>
                                        <text class="card-desc">{{ getTicketDesc() }}</text>
                                    </view>
                                    
                                    <!-- 建议游玩时间卡片 -->
                                    <view class="info-card time-card" @tap="handleTimeCardTap">
                                        <view class="card-row">
                                            <image src="/static/detail/time.png" class="card-icon"></image>
                                            <text class="card-title">游玩时间</text>
                                        </view>
                                        <text class="card-desc">{{ getVisitDuration() }}</text>
                                    </view>
                                    
                                    <!-- 最佳季节卡片 -->
                                    <view class="info-card season-card" @tap="handleSeasonCardTap">
                                        <view class="card-row">
                                            <image src="/static/detail/calendar.png" class="card-icon"></image>
                                            <text class="card-title">最佳季节</text>
                                        </view>
                                        <text class="card-desc">{{ getBestSeason() }}</text>
                                    </view>
                                </view>
                            </scroll-view>
                        </view>
                        
                        <!-- 右侧箭头按钮 -->
                        <view class="arrow-btn" @tap="handleArrowBtnTap">
                            <text class="arrow-icon">›</text>
                        </view>
                    </view>
                </view>

                <!-- 操作按钮 -->
                <view class="action-row">
                    <view class="action-btn" @tap="handleCollect">
                        <uni-icons :type="isCollected ? 'star-filled' : 'star'" :size="20" :color="isCollected ? '#FFB800' : '#666'"></uni-icons>
                        <text>{{ isCollected ? '已收藏' : '收藏' }}</text>
                    </view>
                    <view class="action-btn" @tap="handleShare">
                        <uni-icons type="redo" :size="20" color="#666"></uni-icons>
                        <text>分享</text>
                    </view>
                    <view class="action-btn" @tap="openMap">
                        <uni-icons type="map" :size="20" color="#666"></uni-icons>
                        <text>地图</text>
                    </view>
                </view>
            </view>

            <!-- 简介 -->
            <view class="section">
                <view class="section-title">
                    <text>景点简介</text>
                </view>
                <view class="section-content">
                    <text class="description">{{ spotDetail.description }}</text>
                </view>
            </view>

            <!-- 建筑特色 -->
            <view class="section">
                <view class="section-title">
                    <text>建筑特色</text>
                </view>
                <view class="section-content">
                    <view class="feature-item" v-for="(feature, index) in spotDetail.features" :key="index">
                        <view class="feature-number">{{ index + 1 }}</view>
                        <view class="feature-content">
                            <text class="feature-title">{{ feature.title }}</text>
                            <text class="feature-desc">{{ feature.description }}</text>
                        </view>
                    </view>
                </view>
            </view>


        </view>

        <!-- 底部操作栏 -->
        <view class="detail-footer">
            <view class="action-buttons" :class="{ 'three-buttons': needTicket }">
                <view class="ar-btn" @tap="startARExperience">
                    <uni-icons type="camera" size="20" color="#FFFFFF"></uni-icons>
                    <text>AR体验</text>
                </view>
                <view class="nav-btn" @tap="startNavigation">
                    <uni-icons type="location" size="20" color="#FFFFFF"></uni-icons>
                    <text>前往这里</text>
                </view>
                <!-- 购票按钮 - 仅在需要购票时显示 -->
                <view class="ticket-btn" v-if="needTicket" @tap="goToTicketBooking">
                    <uni-icons type="shop" size="20" color="#FFFFFF"></uni-icons>
                    <text>去购票</text>
                </view>
            </view>
        </view>

        <!-- 添加分享面板 -->
        <view class="share-panel" v-if="showSharePanel" @tap.stop="closeSharePanel">
            <view class="share-content" @tap.stop>
                <view class="share-header">
                    <text class="share-title">分享到</text>
                    <view class="close-btn" @tap="closeSharePanel">
                        <uni-icons type="closeempty" size="20" color="#333"></uni-icons>
                    </view>
                </view>
                
                <view class="share-options">
                    <view class="share-item" @tap="shareToWeChat('friend')">
                        <view class="share-icon wechat">
                            <image src="/static/share/wechat.png" mode="aspectFit"></image>
                        </view>
                        <text>微信好友</text>
                    </view>
                    <view class="share-item" @tap="shareToWeChat('timeline')">
                        <view class="share-icon moments">
                            <image src="/static/share/friend.png" mode="aspectFit"></image>
                        </view>
                        <text>朋友圈</text>
                    </view>
                    <view class="share-item" @tap="shareToQQ('friend')">
                        <view class="share-icon qq">
                            <image src="/static/share/QQ.png" mode="aspectFit"></image>
                        </view>
                        <text>QQ好友</text>
                    </view>
                    <view class="share-item" @tap="shareToQQ('zone')">
                        <view class="share-icon qzone">
                            <image src="/static/share/qzone.png" mode="aspectFit"></image>
                        </view>
                        <text>QQ空间</text>
                    </view>
                    <view class="share-item" @tap="generatePoster">
                        <view class="share-icon poster">
                            <image src="/static/share/post.png" mode="aspectFit"></image>
                        </view>
                        <text>生成海报</text>
                    </view>
                    <view class="share-item" @tap="copyLink">
                        <view class="share-icon link">
                            <image src="/static/share/link.png" mode="aspectFit"></image>
                        </view>
                        <text>复制链接</text>
                    </view>
                </view>
                
                <view class="share-cancel" @tap="closeSharePanel">
                    <text>取消</text>
                </view>
            </view>
        </view>

        <!-- 海报弹窗 -->
        <view class="poster-modal" v-if="showPoster" @tap.stop="closePoster">
            <view class="poster-content" @tap.stop>
                <view class="close-poster" @tap="closePoster">
                    <uni-icons type="closeempty" size="24" color="#fff"></uni-icons>
                </view>
                <view class="poster-image">
                    <image :src="posterUrl" mode="widthFix"></image>
                </view>
                <view class="poster-actions">
                    <button class="save-btn" @tap="savePoster">保存到相册</button>
                </view>
            </view>
        </view>

        <!-- 导航选择弹窗（底部弹窗样式） -->
        <view class="navigation-picker" v-if="showCustomNavigationDialog">
            <view class="picker-mask" @tap="closeNavigationDialog" @touchmove.stop.prevent></view>
            <view class="picker-content" :class="{'picker-content-show': showCustomNavigationDialog}">
                <view class="picker-header">
                    <text class="picker-title">选择导航应用</text>
                    <view class="picker-close" @tap="closeNavigationDialog">
                        <text class="close-icon">×</text>
                    </view>
                </view>
                <view class="picker-body">
                    <view class="nav-item recommended" @tap="chooseBaiduMap">
                        <view class="nav-icon">
                            <image src="/static/nav/baidu.png" mode="aspectFit" class="map-icon"></image>
                        </view>
                        <view class="nav-info">
                            <text class="nav-name">百度地图</text>
                            <text class="nav-desc">驾车导航</text>
                        </view>
                        <view class="recommend-badge">推荐</view>
                    </view>
                    
                    <view class="nav-item" @tap="chooseAmapMap">
                        <view class="nav-icon">
                            <image src="/static/nav/gaode.png" mode="aspectFit" class="map-icon"></image>
                        </view>
                        <view class="nav-info">
                            <text class="nav-name">高德地图</text>
                            <text class="nav-desc">驾车导航</text>
                        </view>
                    </view>
                </view>
            </view>
        </view>

        <!-- 清新纯白下载提示弹窗 -->
        <view class="download-overlay" v-if="showDownloadDialog" @tap="closeDownloadDialog">
            <view class="download-dialog" @tap.stop>
                <view class="download-content">
                    <view class="download-icon">
                        <image v-if="downloadInfo.appName === '百度地图'" src="/static/nav/baidu.png" mode="aspectFit" class="app-logo"></image>
                        <image v-else-if="downloadInfo.appName === '高德地图'" src="/static/nav/gaode.png" mode="aspectFit" class="app-logo"></image>
                        <view v-else class="default-icon">{{ downloadInfo.appName ? downloadInfo.appName.charAt(0) : '应' }}</view>
                    </view>
                    <view class="download-title">需要安装{{ downloadInfo.appName }}</view>
                    <view class="download-desc">为了获得最佳的导航体验，请先安装{{ downloadInfo.appName }}应用</view>
                    <view class="download-buttons">
                        <view class="btn-cancel" @tap="closeDownloadDialog">取消</view>
                        <view class="btn-download" @tap="confirmDownload">去下载</view>
                    </view>
                </view>
            </view>
        </view>
    </view>
</template>

<script>
import api from '@/api/index.js';
import imageCache from '@/utils/imageCache.js';

export default {
    data() {
        return {
            id: null,
            statusBarHeight: 0,
            isLoading: true,
            isCollected: false,
            baseURL: 'http://192.168.194.9:8080',
            spotDetail: {
                id: 0,
                name: '',
                rating: 0,
                address: '',
                tags: [],
                description: '',
                features: [],
                openingHours: '',
                ticketPrice: '',
                suggestedVisitTime: '',
                bestSeason: '',
                images: []
            },
            // 备用虚拟数据，当API没有返回完整数据时使用
            spotsData: {
                1: {
                    id: 1,
                    name: '双塔寺',
                    rating: 4.8,
                    address: '山西省太原市晋源区晋祠镇双塔寺村',
                    tags: ['历史古迹', '寺庙', '文物保护单位'],
                    description: '双塔寺始建于北魏，是中国现存最古老的砖塔之一，也是山西地区重要的佛教胜地。寺内两座砖塔并列而立，造型独特，雕刻精美，是我国古代建筑艺术的杰出代表。寺庙经历了多个朝代的修缮与扩建，保存了丰富的历史信息和文化内涵，是研究中国古代建筑、雕刻和佛教艺术的重要实物资料。',
                    features: [
                        {
                            title: '双塔结构',
                            description: '两座砖塔呈八角形，高约50米，塔身13层，每层有佛龛和精美的浮雕，代表了当时高超的建筑技艺。'
                        },
                        {
                            title: '石雕艺术',
                            description: '寺内保存有大量石雕，题材丰富，包括佛像、飞天、伎乐、花鸟等，刻工精细，风格独特。'
                        },
                        {
                            title: '建筑布局',
                            description: '寺院采用中轴对称布局，主要建筑有山门、天王殿、大雄宝殿、藏经楼等，体现了传统佛教寺院的建筑特点。'
                        }
                    ],
                    openingHours: '08:00-17:30（周一至周日）',
                    ticketPrice: '¥60/人（学生半价）',
                    suggestedVisitTime: '2-3小时',
                    bestSeason: '春季、秋季',
                    images: [
                        'https://tse3-mm.cn.bing.net/th/id/OIP-C.RosxJuZmIW9TH8hyGxrSdAHaEK?w=295&h=180&c=7&r=0&o=5&pid=1.7',
                        'https://tse4-mm.cn.bing.net/th/id/OIP-C.7MJZWJZz3q7DL08STLRxGAHaFo?w=261&h=198&c=7&r=0&o=5&pid=1.7',
                        'https://tse1-mm.cn.bing.net/th/id/OIP-C.OWEcDvNsvq9DoMexFdCODwHaE7?w=283&h=189&c=7&r=0&o=5&pid=1.7'
                    ]
                },
                2: {
                    id: 2,
                    name: '平遥古城',
                    rating: 4.9,
                    address: '山西省晋中市平遥县古城内',
                    tags: ['世界文化遗产', '古城', '明清建筑'],
                    description: '平遥古城始建于西周时期，是中国保存最为完整的古代县城，于1997年被联合国教科文组织列入《世界文化遗产名录》。古城呈方形，城墙全长约6公里，城内街道呈"棋盘式"布局，保存有大量明清时期的传统民居、店铺、庙宇等建筑，是研究中国古代城市规划和建筑艺术的重要实例。',
                    features: [
                        {
                            title: '城墙建筑',
                            description: '平遥古城墙高10米，厚3-5米，设有6座城门，72座敌楼，3000余个垛口，防御系统完备。'
                        },
                        {
                            title: '街巷格局',
                            description: '城内街道呈"十"字形主街加各种小巷的结构，形成独特的"六街十八巷七十二条胡同"的布局。'
                        },
                        {
                            title: '传统民居',
                            description: '城内保存了大量明清时期的传统民居，多为四合院结构，砖木结构，雕梁画栋，体现了北方民居的典型特征。'
                        },
                        {
                            title: '商业建筑',
                            description: '平遥是晋商的发源地，城内保存有大量传统商业建筑，如票号、商铺、镖局等，见证了晋商文化的繁荣。'
                        }
                    ],
                    openingHours: '全天开放（景点08:00-18:00）',
                    ticketPrice: '¥125/人（通票）',
                    suggestedVisitTime: '1-2天',
                    bestSeason: '春季、秋季',
                    images: [
                        'https://tse2-mm.cn.bing.net/th/id/OIP-C.G6FRh2lXGyAQA7KR653x7AHaEo?w=244&h=180&c=7&r=0&o=5&pid=1.7',
                        'https://tse1-mm.cn.bing.net/th/id/OIP-C.HpB8-sjtw7dEQAPjmrcskAHaE6?w=276&h=183&c=7&r=0&o=5&pid=1.7',
                        'https://tse2-mm.cn.bing.net/th/id/OIP-C.dGeFl9ZfJ8Bt_e6w4pGSKwHaDt?w=346&h=180&c=7&r=0&o=5&pid=1.7'
                    ]
                },
                3: {
                    id: 3,
                    name: '乔家大院',
                    rating: 4.7,
                    address: '山西省晋中市祁县乔家堡村',
                    tags: ['晋商民居', '四合院', '历史建筑'],
                    description: '乔家大院是清代著名商人乔致庸的宅院，占地约1万平方米，由6个大院、20个小院组成，是晋商文化的典型代表。大院建筑风格独特，融合了北方四合院的封闭性和南方园林的精巧布局，装饰精美，工艺精湛，反映了清代晋商的富庶生活和审美情趣，是研究晋商文化和传统民居建筑的重要实物资料。',
                    features: [
                        {
                            title: '院落布局',
                            description: '整个建筑群由六个大院、二十个小院组成，呈"喜"字形，布局严谨对称，体现了中国传统建筑的设计理念。'
                        },
                        {
                            title: '木雕艺术',
                            description: '院内木雕精美，题材丰富，包括花鸟、人物、山水等，工艺精湛，是中国传统木雕艺术的典范。'
                        },
                        {
                            title: '砖雕石刻',
                            description: '大院的砖雕和石刻工艺精细，装饰性强，主要分布在门楼、门框、窗棂等处，内容多为吉祥图案。'
                        },
                        {
                            title: '彩绘艺术',
                            description: '院内的彩绘主要分布在梁架、檐下、隔扇等处，色彩鲜艳，图案精美，多为传统吉祥图案和戏曲故事。'
                        }
                    ],
                    openingHours: '08:30-17:30（周一至周日）',
                    ticketPrice: '¥80/人',
                    suggestedVisitTime: '2-3小时',
                    bestSeason: '四季皆宜',
                    images: [
                        'https://tse4-mm.cn.bing.net/th/id/OIP-C.z37ty2ur9vfHI82AGPGMnAHaE8?w=294&h=196&c=7&r=0&o=5&pid=1.7',
                        'https://tse4-mm.cn.bing.net/th/id/OIP-C.I3Nnr4Ve8IaHm5z0fBjJYAHaE8?w=239&h=180&c=7&r=0&o=5&pid=1.7',
                        'https://tse4-mm.cn.bing.net/th/id/OIP-C.hfHsgmC1Z8IKgEnLaqEEhgHaE7?w=286&h=191&c=7&r=0&o=5&pid=1.7'
                    ]
                },
                4: {
                    id: 4,
                    name: '王家大院',
                    rating: 4.6,
                    address: '山西省临汾市灵石县静升镇',
                    tags: ['晋商民居', '传统建筑', '历史文化'],
                    description: '王家大院是清代巨商王家的私人宅院，始建于清康熙年间，历时300余年建成，占地约25万平方米，是一座融官宅、民居、寺庙于一体的建筑群。大院建筑风格独特，融合了北方四合院的规整与南方园林的灵秀，装饰精美，工艺精湛，是研究晋商文化和传统民居建筑的珍贵实例。',
                    features: [
                        {
                            title: '规模宏大',
                            description: '整个建筑群由五条护院、五座祠堂、五座花园组成，共有231间房屋，规模宏大，被誉为"民间故宫"。'
                        },
                        {
                            title: '砖雕工艺',
                            description: '大院的砖雕题材丰富，技艺精湛，主要分布在门楼、影壁、窗户等处，内容包括人物、花鸟、山水等。'
                        },
                        {
                            title: '木雕装饰',
                            description: '大院内的木雕装饰精美，主要分布在门窗、隔扇、梁柱等处，雕刻技法多样，立体感强。'
                        },
                        {
                            title: '院落布局',
                            description: '大院布局严谨，遵循中轴对称的原则，同时结合地形特点，形成高低错落的空间格局，体现了传统建筑的设计智慧。'
                        }
                    ],
                    openingHours: '08:00-18:00（周一至周日）',
                    ticketPrice: '¥90/人',
                    suggestedVisitTime: '3-4小时',
                    bestSeason: '春季、秋季',
                    images: [
                        'https://tse2-mm.cn.bing.net/th/id/OIP-C.1ZeF6GITjZ4r7_-RXaTY1AHaE8?w=272&h=182&c=7&r=0&o=5&pid=1.7',
                        'https://tse3-mm.cn.bing.net/th/id/OIP-C.P-be5tbKOiCsZ5NL_jy2CwHaE3?w=277&h=182&c=7&r=0&o=5&pid=1.7',
                        'https://tse1-mm.cn.bing.net/th/id/OIP-C.JfsDYaRWJe_aG-kpMfCcBwHaE8?w=277&h=185&c=7&r=0&o=5&pid=1.7'
                    ]
                }
            },
            showSharePanel: false,
            showPoster: false,
            posterUrl: '',
            sharePath: '/pages/guide/detail',
            currentSwiperIndex: 0,
            
            // 导航选择相关
            showCustomNavigationDialog: false, // 控制自定义导航选择弹窗
            navigationParams: {}, // 导航参数
            showDownloadDialog: false, // 控制下载提示弹窗
            downloadInfo: {} // 下载信息
        }
    },
    computed: {
        // 判断是否需要购票（非免费景点）
        needTicket() {
            if (!this.spotDetail || !this.spotDetail.ticketPrice) {
                return false; // 没有票价信息，默认免费
            }
            
            const priceText = this.spotDetail.ticketPrice;
            // 如果包含价格符号或不包含"免费"字样，则需要购票
            return (priceText.includes('¥') || priceText.includes('元')) && !priceText.includes('免费');
        }
    },
    onLoad(options) {
        // 获取状态栏高度
        this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
        
        // 检查图片缓存
        imageCache.checkImageCache();
        
        // 获取景点ID并加载数据
        if (options.id) {
            this.id = parseInt(options.id);
            this.loadSpotDetail();
            // 检查收藏状态
            this.checkFavoriteStatus();
        }
    },

    // 监听返回键
    onBackPress() {
        // 如果自定义导航弹窗是打开状态，先关闭弹窗
        if (this.showCustomNavigationDialog) {
            this.closeNavigationDialog();
            return true; // 阻止默认返回行为
        }
        
        // 如果下载弹窗是打开状态，先关闭弹窗
        if (this.showDownloadDialog) {
            this.closeDownloadDialog();
            return true; // 阻止默认返回行为
        }
        
        return false; // 允许默认返回行为
    },
    methods: {
        async loadSpotDetail() {
            this.isLoading = true;
            
            try {
                // 从API获取景点详情
                const res = await api.buildings.getBuildingDetail(this.id);
                console.log('建筑详情响应:', res);
                
                if (res.code === 200 && res.data) {
                    // 处理API返回的数据
                    const buildingData = res.data;
                    
                    // 处理图片URL
                    let images = [];
                    if (buildingData.images) {
                        // 如果images是字符串(JSON格式)，则解析它
                        if (typeof buildingData.images === 'string') {
                            try {
                                images = JSON.parse(buildingData.images);
                            } catch (e) {
                                console.error('解析图片数据失败:', e);
                                images = [];
                            }
                        } else if (Array.isArray(buildingData.images)) {
                            images = buildingData.images;
                        }
                    }
                    
                    // 确保头图添加到轮播图中
                    if (buildingData.image) {
                        // 将头图作为第一张图片
                        if (!images.includes(buildingData.image)) {
                            images.unshift(buildingData.image);
                        }
                    } 
                    
                    // 确保至少有一张图片
                    if (!images || images.length === 0) {
                        // 如果没有图片，使用默认图片
                        images = ['/static/spot-default.png'];
                    }
                    
                    // 处理图片URL，添加baseURL
                    images = images.map(img => {
                        // 使用原始URL，实际加载时会通过getImageUrl处理
                        if (img && (img.startsWith('http://') || img.startsWith('https://'))) {
                            return img;
                        } else if (img && img.startsWith('/')) {
                            return `${this.baseURL}${img}`;
                        } else {
                            return img || '/static/spot-default.png';
                        }
                    });
                    
                    // 处理标签数据
                    let tags;
                    if (buildingData.tags && Array.isArray(buildingData.tags)) {
                        // 直接使用API返回的标签数据
                        tags = buildingData.tags;
                    } else {
                        // 使用备用数据
                        tags = this.spotsData[this.id] ? this.spotsData[this.id].tags : ['历史建筑', '文化遗产'];
                        
                        // 如果有建造年份，添加到标签中
                        if (buildingData.build_year || buildingData.buildYear) {
                            tags.unshift((buildingData.build_year || buildingData.buildYear) + '年建造');
                        }
                    }
                    
                    // 处理建筑特色
                    let features;
                    if (buildingData.features && Array.isArray(buildingData.features) && buildingData.features.length > 0) {
                        // 直接使用API返回的特色数据
                        features = buildingData.features;
                    } else {
                        // 使用备用数据
                        features = this.spotsData[this.id] ? this.spotsData[this.id].features : [
                            {
                                title: '历史价值',
                                description: buildingData.description || '该建筑具有重要的历史价值，见证了当地历史文化的发展。'
                            },
                            {
                                title: '建筑特点',
                                description: '建筑风格独特，展现了传统建筑工艺的精湛技术。'
                            },
                            {
                                title: '文化意义',
                                description: '作为重要的文化遗产，对研究当地历史文化具有重要意义。'
                            }
                        ];
                    }
                    
                    // 更新详情数据
                    this.spotDetail = {
                        id: buildingData.id,
                        name: buildingData.name,
                        rating: buildingData.rating ? parseFloat(buildingData.rating).toFixed(1) : (4.7).toFixed(1), // 使用API返回的真实评分
                        address: buildingData.location || '山西省',
                        tags: tags,
                        description: buildingData.description || '暂无详细描述',
                        features: features,
                        // 使用API返回的参观信息，如果没有则使用默认值
                        openingHours: buildingData.openingHours || '08:00-17:30（周一至周日）',
                        ticketPrice: buildingData.ticketPrice || '¥60/人（学生半价）',
                        suggestedVisitTime: buildingData.suggestedVisitTime || '2-3小时',
                        bestSeason: buildingData.bestSeason || '春季、秋季',
                        images: images,
                        arModelUrl: buildingData.ar_model || buildingData.arModel,
                        // 添加经纬度信息，用于地图导航
                        longitude: buildingData.longitude ? parseFloat(buildingData.longitude) : null,
                        latitude: buildingData.latitude ? parseFloat(buildingData.latitude) : null
                    };
                    
                } else {
                    // 如果API请求失败，尝试使用备用数据
                    if (this.spotsData[this.id]) {
                        this.spotDetail = this.spotsData[this.id];
                        console.log('使用备用数据:', this.spotDetail);
                    } else {
                        uni.showToast({
                            title: res?.message || res?.msg || '景点信息不存在',
                            icon: 'none'
                        });
                        setTimeout(() => {
                            this.goBack();
                        }, 1500);
                    }
                }
            } catch (error) {
                console.error('加载景点详情失败:', error);
                
                // 尝试使用备用数据
                if (this.spotsData[this.id]) {
                    this.spotDetail = this.spotsData[this.id];
                    console.log('出错后使用备用数据:', this.spotDetail);
                } else {
                    uni.showToast({
                        title: '获取景点信息失败',
                        icon: 'none'
                    });
                    setTimeout(() => {
                        this.goBack();
                    }, 1500);
                }
            } finally {
                this.isLoading = false;
            }
        },
        
        // 检查收藏状态
        async checkFavoriteStatus() {
            try {
                // 检查用户是否登录
                const token = uni.getStorageSync('token');
                if (!token) {
                    console.log('用户未登录，无法检查收藏状态');
                    return;
                }
                
                // 调用API检查收藏状态，使用类型4表示景点
                const res = await api.favorites.checkFavoriteStatus(this.id, 4);
                console.log('景点收藏状态响应:', res);
                
                if (res.code === 200) {
                    this.isCollected = res.data;
                }
            } catch (error) {
                console.error('检查收藏状态失败:', error);
            }
        },
        
        goBack() {
            uni.navigateBack();
        },
        
        // 处理收藏/取消收藏
        async handleCollect() {
            // 检查用户是否登录
            const token = uni.getStorageSync('token');
            if (!token) {
                uni.showModal({
                    title: '提示',
                    content: '请先登录后再收藏',
                    confirmText: '去登录',
                    success: (res) => {
                        if (res.confirm) {
                            uni.navigateTo({
                                url: '/pages/login/login'
                            });
                        }
                    }
                });
                return;
            }
            
            uni.showLoading({
                title: this.isCollected ? '取消收藏中...' : '收藏中...'
            });
            
            try {
                // 根据当前收藏状态调用不同的API
                const apiCall = this.isCollected 
                    ? api.favorites.deleteFavorite(this.id, 4) // 类型4表示景点
                    : api.favorites.addFavorite(this.id, 4);
                
                const res = await apiCall;
                uni.hideLoading();
                
                console.log('收藏操作响应:', res);
                
                if (res.code === 200) {
                    // 更新收藏状态
                    this.isCollected = !this.isCollected;
                    
                    uni.showToast({
                        title: this.isCollected ? '收藏成功' : '已取消收藏',
                        icon: 'none'
                    });
                } else {
                    uni.showToast({
                        title: res.message || '操作失败',
                        icon: 'none'
                    });
                }
            } catch (error) {
                uni.hideLoading();
                console.error('收藏操作失败:', error);
                uni.showToast({
                    title: '网络请求失败',
                    icon: 'none'
                });
            }
        },
        
        // 处理分享
        handleShare() {
            this.showSharePanel = true;
        },
        
        // 关闭分享面板
        closeSharePanel() {
            this.showSharePanel = false;
        },
        
        // 分享到微信
        shareToWeChat(scene) {
            // 构建分享参数
            const shareParams = {
                provider: 'weixin',
                scene: scene === 'timeline' ? 'WXSenceTimeline' : 'WXSceneSession',
                type: 0,
                title: this.spotDetail.name,
                summary: this.spotDetail.description.substring(0, 50) + '...',
                imageUrl: this.spotDetail.images && this.spotDetail.images.length > 0 ? this.spotDetail.images[0] : '',
                href: `https://api.zwolno.icu/api/share.php?id=${this.id}`,
                success: () => {
                    this.closeSharePanel();
                    uni.showToast({
                        title: '分享成功',
                        icon: 'success'
                    });
                },
                fail: (err) => {
                    console.error('分享失败:', err);
                    uni.showToast({
                        title: '分享失败',
                        icon: 'none'
                    });
                }
            };
            
            // 调用分享API
            uni.share(shareParams);
        },
        
        // 分享到QQ（待开发）
        shareToQQ(scene) {
            this.closeSharePanel();
            uni.showToast({
                title: scene === 'zone' ? 'QQ空间分享功能待开发' : 'QQ分享功能待开发',
                icon: 'none',
                duration: 2000
            });
        },
        
        // 复制链接
        copyLink() {
            const shareLink = `https://api.zwolno.icu/api/share.php?id=${this.id}`;
            
            uni.setClipboardData({
                data: shareLink,
                success: () => {
                    this.closeSharePanel();
                    uni.showToast({
                        title: '链接已复制',
                        icon: 'success'
                    });
                },
                fail: () => {
                    uni.showToast({
                        title: '复制失败',
                        icon: 'none'
                    });
                }
            });
        },
        
        // 生成分享海报
        async generatePoster() {
            uni.showLoading({
                title: '正在生成海报...'
            });
            
            try {
                // 这里应该根据景点信息动态生成海报
                // 这里简化处理，可以替换成实际的海报生成逻辑
                
                // 模拟生成海报的延迟
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                // 假设这是生成好的海报URL
                // 实际应用中应该调用绘图API或后端服务来生成海报
                this.posterUrl = this.spotDetail.images && this.spotDetail.images.length > 0
                    ? this.spotDetail.images[0]
                    : '/static/spot-default.png';
                    
                this.closeSharePanel();
                this.showPoster = true;
            } catch (error) {
                console.error('生成海报失败:', error);
                uni.showToast({
                    title: '生成海报失败',
                    icon: 'none'
                });
            } finally {
                uni.hideLoading();
            }
        },
        
        // 关闭海报弹窗
        closePoster() {
            this.showPoster = false;
        },
        
        // 保存海报到相册
        savePoster() {
            uni.showLoading({
                title: '正在保存...'
            });
            
            // 保存图片到相册
            uni.saveImageToPhotosAlbum({
                filePath: this.posterUrl,
                success: () => {
                    uni.hideLoading();
                    uni.showToast({
                        title: '已保存到相册',
                        icon: 'success'
                    });
                },
                fail: (err) => {
                    uni.hideLoading();
                    console.error('保存失败:', err);
                    
                    // 如果是权限问题
                    if (err.errMsg.indexOf('auth deny') >= 0) {
                        uni.showModal({
                            title: '提示',
                            content: '保存失败，请授权相册访问权限',
                            confirmText: '去设置',
                            success: (res) => {
                                if (res.confirm) {
                                    uni.openSetting();
                                }
                            }
                        });
                    } else {
                        uni.showToast({
                            title: '保存失败',
                            icon: 'none'
                        });
                    }
                }
            });
        },
        
        openMap() {
            // 检查是否有经纬度数据
            if (!this.spotDetail.longitude || !this.spotDetail.latitude) {
                uni.showToast({
                    title: '暂无位置信息',
                    icon: 'none'
                });
                return;
            }
            
            // 根据景点类型设置不同的缩放级别
            let scale = 18; // 默认比例尺
            
            // 可以根据景点类型或标签来调整比例尺
            if (this.spotDetail.tags.some(tag => tag.includes('古城') || tag.includes('风景区'))) {
                // 大型景点，如古城、大型景区等，使用较小的缩放等级以显示全貌
                scale = 14;
            } else if (this.spotDetail.tags.some(tag => tag.includes('寺庙') || tag.includes('园林'))) {
                // 中型景点，如寺庙、园林等
                scale = 16;
            } else {
                // 小型景点，如单体建筑等
                scale = 18;
            }
            
            // 使用uni.openLocation打开地图
            uni.openLocation({
                latitude: parseFloat(this.spotDetail.latitude),
                longitude: parseFloat(this.spotDetail.longitude),
                name: this.spotDetail.name,
                address: this.spotDetail.address,
                scale: scale, // 地图缩放级别 (3-20)，数字越大缩放比例越高
                success: () => {
                    console.log('成功打开地图');
                },
                fail: (err) => {
                    console.error('打开地图失败:', err);
                    uni.showToast({
                        title: '导航失败，请稍后重试',
                        icon: 'none'
                    });
                }
            });
        },
        
        // AR体验 - 跳转到AR页面
        startARExperience() {
            uni.navigateTo({
                url: `/pages/AR/AR?spotId=${this.id}&spotName=${encodeURIComponent(this.spotDetail.name)}`
            });
        },
        
        // 前往这里 - 唤起导航应用
        startNavigation() {
            // 检查是否有经纬度数据
            if (!this.spotDetail.longitude || !this.spotDetail.latitude) {
                uni.showToast({
                    title: '景点未设置位置信息，无法导航',
                    icon: 'none'
                });
                return;
            }
            
            uni.showLoading({
                title: '准备导航选项...'
            });
            
            // 准备导航参数
            const startLat = 35.461583000000005; // 默认位置，可以根据需要获取用户位置
            const startLng = 119.54130499999997;
            const endLat = this.spotDetail.latitude;
            const endLng = this.spotDetail.longitude;
            const startName = '我的位置';
            const endName = this.spotDetail.name || '目的地';
            
            // 获取系统信息
            const systemInfo = uni.getSystemInfoSync();
            const platform = systemInfo.platform;
            
            console.log('准备启动导航:', {
                platform,
                start: `${startLat},${startLng}`,
                end: `${endLat},${endLng}`,
                spotName: endName
            });
            
            // 延迟执行，确保loading显示
            setTimeout(() => {
                this.showNavigationChoiceDialog(platform, startLat, startLng, endLat, endLng, startName, endName);
            }, 300);
        },
        
        onSwiperChange(e) {
            this.currentSwiperIndex = e.detail.current;
        },
        
        previewImage(index) {
            uni.previewImage({
                current: this.spotDetail.images[index],
                urls: this.spotDetail.images
            });
        },
        
        // 获取图片URL（使用缓存）
        getImageUrl(imageUrl) {
            return imageCache.getImageUrl(imageUrl, this.baseURL);
        },
        
        // 处理图片加载错误
        handleImageError(index) {
            console.error('图片加载失败:', this.spotDetail.images[index]);
            this.spotDetail.images[index] = '/static/spot-default.png';
        },
        
        // 获取开放状态
        getOpenStatus() {
            if (!this.spotDetail.openingHours) return '开放时间';
            
            const hoursText = this.spotDetail.openingHours.toLowerCase();
            
            // 如果是全天开放
            if (hoursText.includes('全天') || hoursText.includes('24小时') || hoursText.includes('全年')) {
                return '开放时间';
            }
            
            // 尝试解析开放时间
            const timeMatch = hoursText.match(/(\d{1,2}):?(\d{0,2})\s*[-到至]\s*(\d{1,2}):?(\d{0,2})/);
            if (timeMatch) {
                const now = new Date();
                const currentHour = now.getHours();
                const currentMinute = now.getMinutes();
                const currentTime = currentHour * 60 + currentMinute;
                
                const openHour = parseInt(timeMatch[1]);
                const openMinute = parseInt(timeMatch[2] || '0');
                const closeHour = parseInt(timeMatch[3]);
                const closeMinute = parseInt(timeMatch[4] || '0');
                
                const openTime = openHour * 60 + openMinute;
                const closeTime = closeHour * 60 + closeMinute;
                
                if (currentTime >= openTime && currentTime <= closeTime) {
                    return '开园中';
                } else {
                    return '今日已闭园';
                }
            }
            
            return '开放时间';
        },
        
        // 获取票务状态
        getTicketStatus() {
            if (!this.spotDetail.ticketPrice) return '免费开放';
            
            const priceText = this.spotDetail.ticketPrice;
            if (priceText.includes('¥') || priceText.includes('元')) {
                return '需购票';
            } else if (priceText.includes('免费')) {
                return '免费开放';
            }
            
            return '免费开放';
        },
        
        // 获取票务描述
        getTicketDesc() {
            if (!this.spotDetail.ticketPrice) return '无需购票';
            
            const priceText = this.spotDetail.ticketPrice;
            if (priceText.includes('¥') || priceText.includes('元')) {
                // 提取价格信息
                const priceMatch = priceText.match(/¥?(\d+)/);
                if (priceMatch) {
                    return `门票¥${priceMatch[1]}起`;
                }
                return priceText;
            } else if (priceText.includes('免费')) {
                return '无需购票';
            }
            
            return '无需购票';
        },
        
        // 获取建议游玩时间
        getVisitDuration() {
            return this.spotDetail.visitDuration || '2-3小时';
        },
        
        // 获取最佳季节
        getBestSeason() {
            return this.spotDetail.bestSeason || '四季皆宜';
        },
        
        // 处理开放状态卡片点击
        handleStatusCardTap() {
            if (this.id) {
                uni.navigateTo({
                    url: `/pages/index/heritage/detail?id=${this.id}`
                });
            } else {
                uni.showToast({
                    title: '景点信息不完整',
                    icon: 'none'
                });
            }
        },
        
        // 处理票务信息卡片点击
        handleTicketCardTap() {
            if (!this.id) {
                uni.showToast({
                    title: '景点信息不完整',
                    icon: 'none'
                });
                return;
            }
            
            // 判断是否为免费景点
            const ticketPrice = this.spotDetail.ticketPrice;
            const isFree = !ticketPrice || 
                          ticketPrice.includes('免费') || 
                          (!ticketPrice.includes('¥') && !ticketPrice.includes('元'));
            
            if (isFree) {
                // 免费景点，跳转到景点详情页
                uni.navigateTo({
                    url: `/pages/index/heritage/detail?id=${this.id}`
                });
            } else {
                // 付费景点，跳转到景点门票页面
                const spotName = encodeURIComponent(this.spotDetail.name || '景点');
                uni.navigateTo({
                    url: `/pages/index/booking/spot-tickets?spotId=${this.id}&spotName=${spotName}`
                });
            }
        },
        
        // 处理游玩时间卡片点击
        handleTimeCardTap() {
            if (this.id) {
                uni.navigateTo({
                    url: `/pages/index/heritage/detail?id=${this.id}`
                });
            } else {
                uni.showToast({
                    title: '景点信息不完整',
                    icon: 'none'
                });
            }
        },
        
        // 处理最佳季节卡片点击
        handleSeasonCardTap() {
            if (this.id) {
                uni.navigateTo({
                    url: `/pages/index/heritage/detail?id=${this.id}`
                });
            } else {
                uni.showToast({
                    title: '景点信息不完整',
                    icon: 'none'
                });
            }
        },
        
        // 处理箭头按钮点击
        handleArrowBtnTap() {
            if (this.id) {
                uni.navigateTo({
                    url: `/pages/index/heritage/detail?id=${this.id}`
                });
            } else {
                uni.showToast({
                    title: '景点信息不完整',
                    icon: 'none'
                });
            }
        },
        
        // 去购票
        goToTicketBooking() {
            if (!this.id) {
                uni.showToast({
                    title: '景点信息不完整',
                    icon: 'none'
                });
                return;
            }
            
            // 跳转到景点门票页面
            const spotName = encodeURIComponent(this.spotDetail.name || '景点');
            uni.navigateTo({
                url: `/pages/index/booking/spot-tickets?spotId=${this.id}&spotName=${spotName}`,
                success: () => {
                    console.log('跳转到门票购买页面成功');
                },
                fail: (err) => {
                    console.error('跳转失败:', err);
                    uni.showToast({
                        title: '页面跳转失败',
                        icon: 'none'
                    });
                }
            });
        },

        // 显示导航选择对话框
        showNavigationChoiceDialog(platform, startLat, startLng, endLat, endLng, startName, endName) {
            uni.hideLoading(); // 隐藏loading
            
            // 保存导航参数
            this.navigationParams = {
                platform,
                startLat,
                startLng,
                endLat,
                endLng,
                startName,
                endName
            };
            
            // 显示导航选择弹窗
            this.showCustomNavigationDialog = true;
        },
        
        // 关闭导航选择弹窗
        closeNavigationDialog() {
            // 先触发滑出动画，延迟后真正关闭
            setTimeout(() => {
                this.showCustomNavigationDialog = false;
                this.navigationParams = {};
            }, 200);
        },
        
        // 选择百度地图
        chooseBaiduMap() {
            const params = this.navigationParams;
            // 立即关闭弹窗
            this.showCustomNavigationDialog = false;
            this.navigationParams = {};
            // 执行导航
            this.executeBaiduNavigation(params.platform, params.startLat, params.startLng, params.endLat, params.endLng, params.startName, params.endName);
        },
        
        // 选择高德地图
        chooseAmapMap() {
            const params = this.navigationParams;
            // 立即关闭弹窗
            this.showCustomNavigationDialog = false;
            this.navigationParams = {};
            // 执行导航
            this.executeAmapNavigation(params.platform, params.startLat, params.startLng, params.endLat, params.endLng, params.startName, params.endName);
        },
        
        // 执行百度地图导航
        executeBaiduNavigation(platform, startLat, startLng, endLat, endLng, startName, endName) {
            // 构建百度地图URL Scheme - 驾车导航
            let baiduUrl = '';
            
            if (platform === 'ios') {
                // iOS百度地图URL Scheme - 驾车导航（使用景区名称作为目的地）
                baiduUrl = `baidumap://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&mode=driving&src=${encodeURIComponent('智绘日照')}`;
            } else {
                // Android百度地图URL Scheme - 驾车导航（使用景区名称作为目的地）
                baiduUrl = `bdapp://map/direction?origin=${encodeURIComponent(startName)}&destination=${encodeURIComponent(endName)}&mode=driving&src=${encodeURIComponent('智绘日照')}`;
            }
            
            console.log('尝试打开百度地图 - 驾车导航:', baiduUrl);
            
            // 尝试打开百度地图
            // #ifdef APP-PLUS
            plus.runtime.openURL(baiduUrl, (res) => {
                // 打开失败，可能是没有安装百度地图
                uni.hideLoading();
                console.log('打开百度地图失败:', res);
                
                // 显示美化的下载弹窗
                const downloadUrl = platform === 'ios' ? 
                    'https://apps.apple.com/cn/app/id452186370' : 
                    'https://map.baidu.com/mobile/';
                this.showDownloadPrompt('百度地图', platform, downloadUrl);
            }, (res) => {
                // 打开成功
                console.log('成功打开百度地图:', res);
                setTimeout(() => {
                    uni.hideLoading();
                    uni.showToast({
                        title: '百度地图已启动',
                        icon: 'success',
                        duration: 1500
                    });
                }, 1000);
            });
            // #endif
            
            // #ifdef H5
            // H5环境下直接跳转到百度地图web版 - 驾车导航
            const webUrl = `https://api.map.baidu.com/direction?origin=${startLat},${startLng}&destination=${endLat},${endLng}&mode=driving&region=日照&output=html&src=${encodeURIComponent('智绘日照')}&origin_name=${encodeURIComponent(startName)}&destination_name=${encodeURIComponent(endName)}`;
            
            try {
                window.open(webUrl, '_blank');
                uni.hideLoading();
                uni.showToast({
                    title: '已启动百度导航',
                    icon: 'success',
                    duration: 2000
                });
            } catch (error) {
                uni.hideLoading();
                console.error('H5打开百度地图失败:', error);
                this.showDownloadPrompt('百度地图', 'h5', 'https://map.baidu.com/mobile/');
            }
            // #endif
            
            // #ifdef MP
            // 小程序环境
            uni.hideLoading();
            uni.openLocation({
                latitude: parseFloat(endLat),
                longitude: parseFloat(endLng),
                name: endName,
                address: `目标位置: ${endName}`,
                scale: 18
            });
            // #endif
        },
        
        // 执行高德地图导航
        executeAmapNavigation(platform, startLat, startLng, endLat, endLng, startName, endName) {
            // 构建高德地图URL Scheme - 使用完整参数格式
            let amapUrl = '';
            
            if (platform === 'ios') {
                // iOS高德地图URL Scheme - 驾车导航（添加sid和did参数）
                amapUrl = `iosamap://path?sourceApplication=${encodeURIComponent('智绘日照')}&sid=&slat=${startLat}&slon=${startLng}&sname=${encodeURIComponent(startName)}&did=&dlat=${endLat}&dlon=${endLng}&dname=${encodeURIComponent(endName)}&dev=0&t=0`;
            } else {
                // Android高德地图URL Scheme - 驾车导航（添加sid和did参数）
                amapUrl = `androidamap://route?sourceApplication=${encodeURIComponent('智绘日照')}&sid=&slat=${startLat}&slon=${startLng}&sname=${encodeURIComponent(startName)}&did=&dlat=${endLat}&dlon=${endLng}&dname=${encodeURIComponent(endName)}&dev=0&t=0`;
            }
            
            console.log('尝试打开高德地图 - 驾车导航:', amapUrl);
            
            // 尝试打开高德地图
            // #ifdef APP-PLUS
            plus.runtime.openURL(amapUrl, (res) => {
                // 打开失败，可能是没有安装高德地图
                uni.hideLoading();
                console.log('打开高德地图失败:', res);
                
                // 显示美化的下载弹窗
                const downloadUrl = platform === 'ios' ? 
                    'https://apps.apple.com/cn/app/id461703208' : 
                    'https://mobile.amap.com/';
                this.showDownloadPrompt('高德地图', platform, downloadUrl);
            }, (res) => {
                // 打开成功
                console.log('成功打开高德地图:', res);
                setTimeout(() => {
                    uni.hideLoading();
                    uni.showToast({
                        title: '高德地图已启动',
                        icon: 'success',
                        duration: 1500
                    });
                }, 1000);
            });
            // #endif
            
            // #ifdef H5
            // H5环境下直接跳转到高德地图web版 - 驾车导航
            const webUrl = `https://uri.amap.com/navigation?from=${startLng},${startLat},${encodeURIComponent(startName)}&to=${endLng},${endLat},${encodeURIComponent(endName)}&mode=driving&policy=1&src=智绘日照&coordinate=gaode&callnative=1`;
            
            try {
                window.open(webUrl, '_blank');
                uni.hideLoading();
                uni.showToast({
                    title: '高德地图已启动',
                    icon: 'success',
                    duration: 1500
                });
            } catch (error) {
                uni.hideLoading();
                console.error('H5打开高德地图失败:', error);
                this.showDownloadPrompt('高德地图', 'h5', 'https://mobile.amap.com/');
            }
            // #endif
            
            // #ifdef MP
            // 小程序环境
            uni.hideLoading();
            uni.openLocation({
                latitude: parseFloat(endLat),
                longitude: parseFloat(endLng),
                name: endName,
                address: `目标位置: ${endName}`,
                scale: 18
            });
            // #endif
        },
        
        // 显示下载弹窗
        showDownloadPrompt(appName, platform, downloadUrl) {
            this.downloadInfo = {
                appName,
                platform,
                downloadUrl
            };
            this.showDownloadDialog = true;
        },
        
        // 关闭下载弹窗
        closeDownloadDialog() {
            this.showDownloadDialog = false;
            this.downloadInfo = {};
        },
        
        // 确认下载
        confirmDownload() {
            const downloadUrl = this.downloadInfo.downloadUrl;
            
            // #ifdef APP-PLUS
            plus.runtime.openURL(downloadUrl, (error) => {
                console.error('打开下载页面失败:', error);
                uni.showToast({
                    title: '无法打开下载页面',
                    icon: 'none'
                });
            });
            // #endif
            
            // #ifdef H5
            window.open(downloadUrl, '_blank');
            // #endif
            
            // #ifdef MP
            // 小程序中无法直接打开外部链接，提示用户
            uni.showToast({
                title: '请在浏览器中搜索并下载',
                icon: 'none',
                duration: 3000
            });
            // #endif
            
            this.closeDownloadDialog();
        }
    }
}
</script>

<style lang="scss">
.detail-container {
    background-color: #f8f8f8;
    min-height: 100vh;
    position: relative;

    .swiper-container {
        height: 45vh;
        position: relative;
        
        &::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: linear-gradient(to top, rgba(0,0,0,0.4), transparent);
            z-index: 5;
        }
        
        .swiper {
            height: 100%;
            position: relative;
            
            .swiper-image {
                width: 100%;
                height: 100%;
            }
        }
        
        .swiper-indicator {
            position: absolute;
            right: 20rpx;
            bottom: 100rpx;
            top: auto;
            background-color: rgba(0, 0, 0, 0.5);
            color: #ffffff;
            padding: 6rpx 16rpx;
            border-radius: 30rpx;
            font-size: 24rpx;
            z-index: 10;
        }
    }

    .back-btn {
        position: absolute;
        left: 20px;
        width: 40px;
        height: 40px;
        background-color: rgba(0, 0, 0, 0.5);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 100;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .content {
        margin-top: -30px;
        background-color: #fff;
        border-radius: 20px 20px 0 0;
        padding: 24px;
        padding-bottom: 80px;
        position: relative;
        z-index: 10;
        box-shadow: 0 -10px 20px rgba(0,0,0,0.1);

        .basic-info {
            margin-bottom: 24px;
            
            .title-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 12px;
                
                .title {
                    font-size: 24px;
                    font-weight: bold;
                    color: #333;
                }
                
                .rating {
                    display: flex;
                    align-items: center;
                    gap: 5px;
                    
                    text {
                        color: #666;
                        font-size: 16px;
                    }
                }
            }
            
            .address-row {
                display: flex;
                align-items: center;
                gap: 6px;
                margin-bottom: 16px;
                
                text {
                    color: #666;
                    font-size: 14px;
                }
            }
            
            .tag-row {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-bottom: 16px;
                
                .tag {
                    padding: 4px 14px;
                    background-color: #f0f2f5;
                    border-radius: 16px;
                    font-size: 12px;
                    color: #4A5568;
                    font-weight: 500;
                }
            }
            
            // 参观信息容器
            .visit-info-container {
                margin-bottom: 20px;
                
                .visit-info-wrapper {
                    display: flex;
                    align-items: center;
                    padding: 16rpx;
                    margin: 12rpx 0;
                    
                    .info-cards-container {
                        flex: 1;
                        background-color: #ffffff;
                        padding: 20rpx;
                        overflow: hidden; /* 防止内容溢出 */
                        position: relative; /* 建立层叠上下文 */
                        
                        // 使用伪元素创建阴影层
                        &::after {
                            content: '';
                            position: absolute;
                            top: 0;
                            left: 0;
                            right: 0;
                            bottom: 0;
                            pointer-events: none; /* 不阻挡点击事件 */
                            z-index: 10; /* 确保在最上层 */
                            -moz-box-shadow: inset -12px 0 12px -12px #CCC;
                            -webkit-box-shadow: inset -12px 0 12px -12px #CCC;
                            box-shadow: inset -12px 0 12px -12px #CCC;
                        }
                        

                        
                        .info-cards-scroll {
                            width: calc(100% + 40rpx); /* 宽度扩展到抵消左右padding */
                            height: 120rpx; /* 给滚动视图一个固定高度 */
                            margin: 0 -20rpx; /* 负margin让滚动视图边界与容器边界重合 */
                            white-space: nowrap;
                            background-color: #ffffff; /* 纯白背景 */
                            
                            // 隐藏滚动条
                            &::-webkit-scrollbar {
                                display: none;
                            }
                            scrollbar-width: none; /* Firefox */
                            -ms-overflow-style: none; /* IE 10+ */
                        }
                        
                        .info-cards {
                            display: inline-flex; /* 改为inline-flex */
                            gap: 16rpx;
                            height: 100%;
                            align-items: stretch;
                            padding: 0 20rpx; /* 给卡片添加左右padding */
                            
                            .info-card {
                                flex: none;
                                width: 200rpx; /* 增加卡片宽度 */
                                background-color: #f0f2f5; /* 加深背景颜色 */
                                border-radius: 12rpx;
                                padding: 16rpx;
                                box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.08); /* 外阴影替代边框 */
                                min-height: 80rpx;
                                display: flex;
                                flex-direction: column;
                                justify-content: center;
                                transition: all 0.2s ease; /* 添加过渡动画 */
                                cursor: pointer; /* 添加点击指针 */
                                
                                /* 卡片点击动画 */
                                &:active {
                                    transform: scale(0.98) translateY(1rpx);
                                    box-shadow: 0 1rpx 4rpx rgba(0, 0, 0, 0.12);
                                    background-color: #e6e9ed;
                                }
                                
                                .card-row {
                                display: flex;
                                align-items: center;
                                gap: 8rpx;
                                margin-bottom: 8rpx;
                                
                                .card-icon {
                                    width: 28rpx;
                                    height: 28rpx;
                                    flex-shrink: 0;
                                }
                                
                                .card-title {
                                    font-size: 28rpx;
                                    font-weight: 600;
                                    color: #333333;
                                    white-space: nowrap;
                                    overflow: hidden;
                                    text-overflow: ellipsis;
                                }
                            }
                            
                            .card-desc {
                                font-size: 24rpx;
                                color: #666666;
                                line-height: 1.4;
                                white-space: nowrap;
                                overflow: hidden;
                                text-overflow: ellipsis;
                            }
                            
                            &.status-card {
                                .card-title {
                                    color: #00AFA1;
                                }
                                
                                .card-icon {
                                    // 时钟图标使用绿色滤镜
                                    filter: brightness(0) saturate(100%) invert(44%) sepia(93%) saturate(1352%) hue-rotate(145deg) brightness(101%) contrast(101%);
                                }
                            }
                            
                            &.ticket-card {
                                .card-title {
                                    color: #333333;
                                }
                                
                                .card-icon {
                                    // 票券图标保持原色，或使用深灰色滤镜
                                    filter: brightness(0) saturate(100%) invert(20%) sepia(0%) saturate(0%) hue-rotate(0deg) brightness(0%) contrast(100%);
                                }
                            }
                            
                            &.time-card {
                                .card-title {
                                    color: #FA8C16;
                                }
                                
                                .card-icon {
                                    // 时间图标使用橙色滤镜
                                    filter: brightness(0) saturate(100%) invert(63%) sepia(74%) saturate(1792%) hue-rotate(14deg) brightness(101%) contrast(96%);
                                }
                            }
                            
                            &.season-card {
                                .card-title {
                                    color: #52C41A;
                                }
                                
                                .card-icon {
                                    // 季节图标使用绿色滤镜
                                    filter: brightness(0) saturate(100%) invert(58%) sepia(78%) saturate(1200%) hue-rotate(88deg) brightness(119%) contrast(119%);
                                }
                            }
                        }
                    }
                }
                
                .arrow-btn {
                    width: 48rpx;
                    height: 48rpx;
                    border-radius: 50%;
                    background-color: #ffffff;
                    border: 1px solid rgba(0, 0, 0, 0.1);
                    box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.06);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin-left: 16rpx;
                    flex-shrink: 0;
                    transition: all 0.3s ease;
                    
                    .arrow-icon {
                        font-size: 24rpx;
                        color: #666666;
                        font-weight: bold;
                    }
                    
                    &:active {
                        background-color: #f8f9fa;
                        transform: scale(0.95);
                    }
                }
            }
        }
            
            .action-row {
                display: flex;
                justify-content: space-around;
                border-top: 1px solid #eee;
                margin-top: 15px;
                padding-top: 20px;
                gap: 12px;
                
                .action-btn {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    width: 60px;
                    height: 60px;
                    background-color: #ffffff;
                    border-radius: 16px;
                    padding: 12px;
                    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
                    transition: all 0.3s ease;
                    position: relative;
                    overflow: hidden;
                    
                    &:active {
                        transform: translateY(2px);
                        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
                    }
                    
                    text {
                        font-size: 14px;
                        color: #4A5568;
                        font-weight: 500;
                        margin-top: 8px;
                    }
                }
            }
        }
        
        .section {
            margin-bottom: 30px;
            
            .section-title {
                margin-bottom: 16px;
                border-left: 4px solid #4A5568;
                padding-left: 12px;
                
                text {
                    font-size: 18px;
                    font-weight: bold;
                    color: #333;
                }
            }
            
            .section-content {
                .description {
                    font-size: 15px;
                    color: #666;
                    line-height: 1.7;
                    text-align: justify;
                }
                
                .feature-item {
                    display: flex;
                    margin-bottom: 18px;
                    
                    .feature-number {
                        width: 28px;
                        height: 28px;
                        background: linear-gradient(135deg, #4A5568, #2D3748);
                        color: #fff;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 14px;
                        margin-right: 12px;
                        flex-shrink: 0;
                        box-shadow: 0 2px 6px rgba(74, 85, 104, 0.2);
                    }
                    
                    .feature-content {
                        flex: 1;
                        
                        .feature-title {
                            font-size: 16px;
                            font-weight: bold;
                            color: #333;
                            margin-bottom: 6px;
                            display: block;
                        }
                        
                        .feature-desc {
                            font-size: 14px;
                            color: #666;
                            line-height: 1.6;
                        }
                    }
                }
                

            }
        }
    }
    
    .detail-footer {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background-color: #fff;
        padding: 16px 12px 24px;
        box-shadow: 0 -4px 15px rgba(0, 0, 0, 0.08);
        display: flex;
        justify-content: center;
        z-index: 999;
        
        .action-buttons {
            width: 100%;
            max-width: 100%;
            display: flex;
            gap: 12px;
            
            &.three-buttons {
                gap: 10px; // 三个按钮时稍微缩小间距
            }
            
            .ar-btn, .nav-btn, .ticket-btn {
                flex: 1;
                height: 56px;
                border-radius: 28px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                box-shadow: 0 8px 20px rgba(45, 55, 72, 0.3);
                transition: all 0.3s ease;
                position: relative;
                overflow: hidden;
                
                // 添加高光效果
                &::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 50%;
                    background: linear-gradient(to bottom, rgba(255, 255, 255, 0.2), transparent);
                    border-radius: 28px 28px 0 0;
                }
                
                &:active {
                    transform: scale(0.96);
                    box-shadow: 0 4px 12px rgba(45, 55, 72, 0.25);
                }
                
                text {
                    color: #fff;
                    font-size: 15px;
                    font-weight: 600;
                    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
                    position: relative;
                    z-index: 1;
                }
                
                uni-icons {
                    position: relative;
                    z-index: 1;
                }
            }
            
            .ar-btn {
                background: linear-gradient(135deg, #4A5568, #2D3748);
                box-shadow: 0 8px 20px rgba(74, 85, 104, 0.3);
                
                &:active {
                    box-shadow: 0 4px 12px rgba(74, 85, 104, 0.25);
                }
            }
            
            .nav-btn {
                background: linear-gradient(135deg, #3182CE, #2B6CB0);
                box-shadow: 0 8px 20px rgba(49, 130, 206, 0.3);
                
                &:active {
                    box-shadow: 0 4px 12px rgba(49, 130, 206, 0.25);
                }
            }
            
            .ticket-btn {
                background: linear-gradient(135deg, #FFA000, #FF8F00);
                box-shadow: 0 8px 20px rgba(255, 160, 0, 0.3);
                
                &:active {
                    box-shadow: 0 4px 12px rgba(255, 160, 0, 0.25);
                }
            }
        }
    }
}

// 添加分享面板样式
.share-panel {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 999;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    
    .share-content {
        background-color: #fff;
        border-radius: 24rpx 24rpx 0 0;
        padding-top: 30rpx;
        animation: slide-up 0.3s ease-out;
        
        .share-header {
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            padding: 0 30rpx 20rpx;
            
            .share-title {
                font-size: 32rpx;
                font-weight: 500;
                text-align: center;
            }
            
            .close-btn {
                position: absolute;
                right: 30rpx;
                top: 0;
                padding: 10rpx;
            }
        }
        
        .share-options {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            padding: 30rpx 20rpx 50rpx;
            
            .share-item {
                width: 25%;
                display: flex;
                flex-direction: column;
                align-items: center;
                margin-bottom: 40rpx;
                
                .share-icon {
                    width: 100rpx;
                    height: 100rpx;
                    border-radius: 20rpx;
                    margin-bottom: 16rpx;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background-color: #ffffff;
                    box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
                    
                    image {
                        width: 70%;
                        height: 70%;
                    }
                }
                
                text {
                    font-size: 24rpx;
                    color: #333;
                }
            }
        }
        
        .share-cancel {
            height: 100rpx;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30rpx;
            color: #333;
            border-top: 1px solid #eee;
        }
    }
}

// 海报弹窗样式
.poster-modal {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    background-color: rgba(0, 0, 0, 0.8);
    z-index: 999;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    
    .poster-content {
        width: 80%;
        max-height: 90vh;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        
        .close-poster {
            position: absolute;
            right: -60rpx;
            top: -60rpx;
            padding: 20rpx;
        }
        
        .poster-image {
            width: 100%;
            background-color: #fff;
            border-radius: 16rpx;
            overflow: hidden;
            margin-bottom: 30rpx;
            
            image {
                width: 100%;
            }
        }
        
        .poster-actions {
            width: 100%;
            
            .save-btn {
                width: 100%;
                height: 80rpx;
                background: linear-gradient(135deg, #FF8F1F, #FA541C);
                color: #fff;
                border-radius: 40rpx;
                font-size: 30rpx;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 4rpx 16rpx rgba(250, 84, 28, 0.4);
            }
        }
    }
}

@keyframes slide-up {
    from {
        transform: translateY(100%);
    }
    to {
        transform: translateY(0);
    }
}

// 导航选择弹窗样式（底部弹窗）
.navigation-picker {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 10000;
    
    .picker-mask {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 1;
    }
    
    .picker-content {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #fff;
        border-radius: 20rpx 20rpx 0 0;
        overflow: hidden;
        padding: 0 0 env(safe-area-inset-bottom);
        transform: translateY(100%);
        transition: transform 0.3s ease;
        z-index: 2;
        
        &.picker-content-show {
            transform: translateY(0);
        }
    }
    
    .picker-header {
        height: 100rpx;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        border-bottom: 1rpx solid #f5f5f5;
        
        .picker-title {
            font-size: 32rpx;
            font-weight: 500;
            color: #333;
        }
        
        .picker-close {
            position: absolute;
            right: 30rpx;
            top: 50%;
            transform: translateY(-50%);
            width: 60rpx;
            height: 60rpx;
            display: flex;
            align-items: center;
            justify-content: center;
            
            .close-icon {
                font-size: 40rpx;
                color: #999;
                font-weight: 300;
            }
        }
    }
    
    .picker-body {
        padding: 30rpx;
        
        .nav-item {
            height: 120rpx;
            display: flex;
            align-items: center;
            background-color: #f8f8f8;
            margin-bottom: 20rpx;
            border-radius: 12rpx;
            padding: 0 30rpx;
            position: relative;
            transition: all 0.2s ease;
            
            &:last-child {
                margin-bottom: 0;
            }
            
            &:active {
                opacity: 0.8;
            }
            
            &.recommended {
                background-color: #f0f8ff;
                border: 1rpx solid #4a90e2;
            }
            
            .nav-icon {
                width: 60rpx;
                height: 60rpx;
                margin-right: 20rpx;
                flex-shrink: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                
                .map-icon {
                    width: 100%;
                    height: 100%;
                }
            }
            
            .nav-info {
                flex: 1;
                
                .nav-name {
                    font-size: 32rpx;
                    color: #333;
                    font-weight: 500;
                    display: block;
                    margin-bottom: 4rpx;
                }
                
                .nav-desc {
                    font-size: 24rpx;
                    color: #666;
                    display: block;
                }
            }
            
            .recommend-badge {
                position: absolute;
                top: -8rpx;
                right: -8rpx;
                background: linear-gradient(45deg, #FF6D00, #FF8F00);
                color: #ffffff;
                font-size: 20rpx;
                font-weight: 600;
                padding: 4rpx 12rpx;
                border-radius: 12rpx;
                box-shadow: 0 2rpx 8rpx rgba(255, 109, 0, 0.3);
            }
        }
    }
}

// 清新纯白下载弹窗样式
.download-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.4);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(6rpx);
    animation: fadeIn 0.3s ease-out;
    
    .download-dialog {
        width: 80%;
        max-width: 480rpx;
        background: #ffffff;
        border-radius: 24rpx;
        overflow: hidden;
        box-shadow: 0 20rpx 60rpx rgba(0, 0, 0, 0.1);
        animation: dialogSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        
        .download-content {
            padding: 60rpx 40rpx 40rpx;
            text-align: center;
            
            .download-icon {
                width: 100rpx;
                height: 100rpx;
                margin: 0 auto 30rpx;
                display: flex;
                align-items: center;
                justify-content: center;
                
                .app-logo {
                    width: 100%;
                    height: 100%;
                }
                
                .default-icon {
                    width: 100rpx;
                    height: 100rpx;
                    background: #f0f0f0;
                    border-radius: 20rpx;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 40rpx;
                    font-weight: 500;
                    color: #999;
                }
            }
            
            .download-title {
                font-size: 36rpx;
                font-weight: 600;
                color: #333;
                margin-bottom: 16rpx;
            }
            
            .download-desc {
                font-size: 28rpx;
                color: #666;
                line-height: 1.5;
                margin-bottom: 50rpx;
                padding: 0 20rpx;
            }
            
            .download-buttons {
                display: flex;
                gap: 20rpx;
                
                .btn-cancel,
                .btn-download {
                    flex: 1;
                    height: 88rpx;
                    line-height: 88rpx;
                    border-radius: 44rpx;
                    font-size: 32rpx;
                    font-weight: 500;
                    text-align: center;
                    transition: all 0.2s ease;
                    
                    &:active {
                        transform: scale(0.96);
                    }
                }
                
                .btn-cancel {
                    background: #f8f8f8;
                    color: #666;
                    border: 1rpx solid #f0f0f0;
                    
                    &:active {
                        background: #f0f0f0;
                    }
                }
                
                .btn-download {
                    background: #4a90e2;
                    color: #ffffff;
                    box-shadow: 0 4rpx 16rpx rgba(74, 144, 226, 0.3);
                    
                    &:active {
                        background: #3d7bc6;
                        box-shadow: 0 2rpx 12rpx rgba(74, 144, 226, 0.25);
                    }
                }
            }
        }
    }
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes dialogSlideIn {
    from {
        opacity: 0;
        transform: scale(0.8) translateY(50rpx);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}
</style>