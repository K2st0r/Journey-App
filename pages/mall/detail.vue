<template>
	<view class="detail-container">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">商品详情</text>
		</view>

		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">加载中...</text>
		</view>

		<!-- 商品信息 -->
		<scroll-view v-else class="content" scroll-y="true"
			:style="{ height: `calc(100vh - ${statusBarHeight + 88}px - 100rpx)`, paddingTop: statusBarHeight + 47 + 'px' }">
			<!-- 商品主图 -->
			<view class="product-image">
				<image :src="getImageUrl(product.image)" mode="aspectFill" @error="onImageError"></image>
				<view v-if="isNew" class="new-tag"></view>
			</view>

			<!-- 商品基本信息 -->
			<view class="product-info">
				<view class="product-name-container">
					<view class="product-name">{{ formatDisplayText(product.name, '商品名称') }}</view>
					<!-- AR试戴按钮 - 只有文创手表才显示 -->
					<view class="ar-try-btn" v-if="isWatchProduct" @tap="goToARTryOn">
						<uni-icons type="eye" size="16" color="#fff"></uni-icons>
						<text class="ar-try-text">AR试戴</text>
					</view>
				</view>
				<view class="product-price">
					<text class="price">¥{{ formatPrice(product.price) }}</text>
					<text class="sales">已售 {{ formatNumber(product.sales) }}</text>
				</view>
				<view class="product-rating">
					<uni-rate :value="formatRating(product.rating)" size="14" readonly></uni-rate>
					<text class="rating-text">{{ formatRating(product.rating).toFixed(1) }}分</text>
				</view>
			</view>

			<!-- 商品描述 -->
			<view class="product-desc">
				<view class="section-title">商品描述</view>
				<view class="desc-content">{{ formatDisplayText(product.description, '暂无描述') }}</view>
			</view>

			<!-- 商品详情 -->
			<view class="product-details" v-if="hasValidDetails(product.details)">
				<view class="section-title">详细信息</view>
				<view class="details-content" v-html="formatDisplayText(product.details, '暂无详细信息')"></view>
			</view>

			<!-- 推荐商品 -->
			<view class="recommend-products" v-if="recommendProducts.length > 0">
				<view class="section-title">相关推荐</view>
				<scroll-view class="recommend-list" scroll-x="true" show-scrollbar="false">
					<view class="recommend-item" v-for="(item, index) in recommendProducts" :key="index"
						@tap="goToDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
						<view class="recommend-info">
							<view class="recommend-name">{{ formatDisplayText(item.name, '推荐商品') }}</view>
							<view class="recommend-price">¥{{ formatPrice(item.price) }}</view>
						</view>
					</view>
				</scroll-view>
				<view class="scroll-indicator">
					<view class="indicator-dot" v-for="(item, index) in Math.ceil(recommendProducts.length / 3)" 
						:key="index" :class="{ active: index === 0 }"></view>
				</view>
			</view>
			
			<!-- 底部安全区域 -->
			<view class="safe-area-block"></view>
		</scroll-view>

		<!-- 底部操作栏 -->
		<view class="bottom-bar">
			<view class="action-buttons">
				<view class="action-item" @tap="goToCart">
					<view class="cart-icon">
						<uni-icons type="cart" size="24" color="#666"></uni-icons>
						<view v-if="cartCount > 0" class="cart-badge">{{ cartCount > 99 ? '99+' : cartCount }}</view>
					</view>
					<text>购物车</text>
				</view>
				<view class="action-item" @tap="addToCart">
					<uni-icons type="cart-filled" size="24" color="#ff6b35"></uni-icons>
					<text>加购物车</text>
				</view>
				<view class="action-item" @tap="toggleFavorite">
					<uni-icons :type="isFavorite ? 'star-filled' : 'star'" size="24" :color="isFavorite ? '#ff6b35' : '#666'"></uni-icons>
					<text>收藏</text>
				</view>
				<button class="buy-now" @tap="buyNow">立即购买</button>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				productId: null,
				product: {
					id: null,
					name: '加载中...',
					price: 0,
					image: '/static/default-product.png',
					description: '加载中...',
					details: '',
					rating: 5,
					sales: 0,
					stock: 999,
					category: '',
					categoryId: null,
					createTime: ''
				},
				recommendProducts: [],
				isNew: false,
				isLoading: true,
				baseURL: 'https://api.zwolno.icu',
				cartCount: 0, // 购物车商品数量
				isFavorite: false // 是否已收藏
			}
		},
		computed: {
			// 判断是否为文创手表商品
			isWatchProduct() {
				if (!this.product || !this.product.name) return false;
				const productName = this.product.name.toLowerCase();
				// 检查商品名称是否包含手表相关关键词
				return productName.includes('手表') || 
					   productName.includes('腕表') || 
					   productName.includes('智能表') ||
					   productName.includes('watch') ||
					   (this.product.category && this.product.category.includes('手表'));
			}
		},
		onLoad(options) {
			console.log('===== 商品详情页面初始化 =====');
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			console.log('设备信息:', systemInfo);

			// 获取商品ID
			if (options.id) {
				this.productId = Number(options.id);
				console.log('商品ID:', this.productId);
				this.loadProductDetail();
				this.loadCartCount(); // 加载购物车数量
				this.checkFavoriteStatus(); // 检查收藏状态
			} else {
				console.error('未提供商品ID');
				uni.showToast({
					title: '商品信息错误',
					icon: 'none'
				});
			}
		},
		
		onShow() {
			// 页面显示时重新加载购物车数量，确保数据同步
			console.log('商品详情页面显示，重新加载购物车数量');
			this.loadCartCount();
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},

			// 跳转到AR试戴
			goToARTryOn() {
				console.log('跳转到AR试戴功能');
				
				// 添加触感反馈
				uni.vibrateShort({
					success: function () {
						console.log('AR试戴按钮触感反馈');
					}
				});
				
				// 跳转到AR页面，并定位到AR试戴分类
				uni.navigateTo({
					url: '/pages/AR/AR?tab=3', // tab=3 对应AR试戴分类
					success: () => {
						console.log('成功跳转到AR试戴页面');
					},
					fail: (err) => {
						console.error('跳转AR试戴页面失败:', err);
						uni.showToast({
							title: '打开AR试戴失败',
							icon: 'none'
						});
					}
				});
			},

					// 加载商品详情
		loadProductDetail() {
			console.log('开始加载商品详情...');
			this.isLoading = true;
			
			api.product.getProductDetail(this.productId)
				.then(res => {
					console.log('商品详情API响应:', res);
					console.log('当前环境:', process.env.NODE_ENV);
					console.log('API URL:', `${this.baseURL}/api/product/getProductDetail?id=${this.productId}`);
					
					if (res && res.code === 200 && res.data) {
						console.log('API返回的原始数据:', JSON.stringify(res.data, null, 2));
						
						// 使用增强的数据验证和修复
						this.product = this.validateAndFixProductData(res.data);
						
						// 处理图片URL（二次确保）
						this.product.image = this.getImageUrl(this.product.image);
						
						// 判断是否为新品
						try {
							if (this.product.createTime && this.product.createTime !== '') {
								const now = new Date();
								const createTime = new Date(this.product.createTime);
								const diffDays = Math.floor((now - createTime) / (24 * 60 * 60 * 1000));
								this.isNew = diffDays < 15 && diffDays >= 0;
								console.log('新品计算结果:', { createTime: this.product.createTime, diffDays, isNew: this.isNew });
							} else {
								this.isNew = false;
							}
						} catch (error) {
							console.warn('新品判断失败:', error);
							this.isNew = false;
						}
						
						console.log('=== 最终商品数据 ===');
						console.log('ID:', this.product.id);
						console.log('名称:', this.product.name);
						console.log('价格:', this.product.price);
						console.log('描述:', this.product.description);
						console.log('图片:', this.product.image);
						console.log('评分:', this.product.rating);
						console.log('销量:', this.product.sales);
						console.log('库存:', this.product.stock);
						console.log('=== 数据验证完成 ===');
						
						// 最后的数据完整性检查
						this.performFinalDataCheck();
						
						// 加载推荐商品
						this.loadRecommendProducts();
					} else {
						console.warn('商品详情响应异常:', res);
						console.log('响应码:', res?.code);
						console.log('响应数据:', res?.data);
						console.log('响应消息:', res?.message);
						this.handleProductDetailError();
					}
				})
				.catch(err => {
					console.error('获取商品详情失败:', err);
					console.log('错误详情:', err.response || err.message || err);
					this.handleProductDetailError();
				})
				.finally(() => {
					this.isLoading = false;
				});
		},
			
			// 处理商品详情加载失败的情况
			handleProductDetailError() {
				console.log('使用模拟数据作为备选方案');
				
				// 尝试从本地模拟数据加载
				try {
					import('@/static/mock/mall.js').then(module => {
						if (module && module.getProductDetail) {
							const response = module.getProductDetail(this.productId);
							if (response && response.code === 200 && response.data) {
								// 确保数据完整性
								this.product = {
									...this.product, // 保留默认值
									...response.data, // 覆盖API返回的数据
									image: this.getImageUrl(response.data.image || ''),
									name: response.data.name || '商品名称',
									price: response.data.price || 0,
									description: response.data.description || '暂无描述'
								};
								
								// 判断是否为新品
								this.isNew = (this.product.id >= 300 && this.product.id < 400) || false;
								
								// 加载推荐商品
								this.loadRecommendProducts();
								
								console.log('成功加载备用商品数据:', this.product);
							} else {
								this.handleFallbackProduct();
							}
						} else {
							this.handleFallbackProduct();
						}
					}).catch(err => {
						console.error('加载模拟数据失败:', err);
						this.handleFallbackProduct();
					});
				} catch (error) {
					console.error('导入模拟数据模块失败:', error);
					this.handleFallbackProduct();
				}
			},
			
			// 处理最后的兜底数据
			handleFallbackProduct() {
				console.log('使用兜底商品数据');
				this.product = {
					...this.product,
					id: this.productId,
					name: '暂无商品信息',
					price: 0,
					image: '/static/default-product.png',
					description: '暂时无法获取商品详情，请稍后重试',
					rating: 5,
					sales: 0
				};
				
				uni.showToast({
					title: '商品信息加载失败',
					icon: 'none',
					duration: 2000
				});
			},

			// 加载推荐商品
			loadRecommendProducts() {
				console.log('开始加载推荐商品...');
				console.log('当前商品信息:', this.product);
				
				const categoryId = this.product.categoryId || this.product.category_id || this.product.category;
				console.log('检测到的分类ID:', categoryId);
				
				if (!categoryId) {
					console.warn('商品没有分类ID，无法加载推荐商品');
					console.log('可用的分类字段:', {
						categoryId: this.product.categoryId,
						category_id: this.product.category_id,
						category: this.product.category
					});
					return;
				}
				
				api.product.getCategoryProducts(categoryId, 1, 5)
					.then(res => {
						console.log('推荐商品API响应:', res);
						if (res.code === 200 && res.data && res.data.list) {
							// 过滤掉当前商品，最多显示4个推荐商品
							this.recommendProducts = res.data.list
								.filter(item => item && item.id && item.id !== this.product.id)
								.slice(0, 4)
								.map(item => {
									// 处理图片URL和确保数据完整性
									return {
										...item,
										id: item.id,
										name: item.name || '推荐商品',
										price: parseFloat(item.price) || 0,
										image: this.getImageUrl(item.image || '')
									};
								});
							
							console.log('推荐商品处理完成:', this.recommendProducts);
						} else {
							console.warn('推荐商品响应异常:', res);
							this.handleRecommendProductsError();
						}
					})
					.catch(err => {
						console.error('获取推荐商品失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						this.handleRecommendProductsError();
					});
			},
			
			// 处理推荐商品加载失败的情况
			handleRecommendProductsError() {
				console.log('使用模拟推荐商品数据');
				
				try {
					// 从本地模拟数据加载
					import('@/static/mock/mall.js').then(module => {
						if (module && module.getCategoryProducts) {
							const categoryId = this.product.categoryId || this.product.category_id || this.product.category;
							const response = module.getCategoryProducts(categoryId);
							
							if (response && response.code === 200 && response.data && response.data.list) {
								// 过滤掉当前商品，最多显示4个推荐商品
								this.recommendProducts = response.data.list
									.filter(item => item && item.id && item.id !== this.product.id)
									.slice(0, 4)
									.map(item => ({
										...item,
										name: item.name || '推荐商品',
										price: parseFloat(item.price) || 0,
										image: this.getImageUrl(item.image || '')
									}));
								
								console.log('成功加载备用推荐商品:', this.recommendProducts);
							}
						}
					}).catch(err => {
						console.error('加载推荐商品备用数据失败:', err);
						this.recommendProducts = [];
					});
				} catch (error) {
					console.error('导入推荐商品模块失败:', error);
					this.recommendProducts = [];
				}
			},

			// 跳转到其他商品详情
			goToDetail(id) {
				uni.redirectTo({
					url: `/pages/mall/detail?id=${id}`
				});
			},
			
			// 跳转到购物车页面
			goToCart() {
				console.log('跳转到购物车页面');
				uni.navigateTo({
					url: '/pages/mall/cart'
				});
			},
			
					// 处理图片URL
		getImageUrl(image) {
			// 处理各种异常情况
			if (!image || image === null || image === undefined || 
				image === 'null' || image === 'undefined' || 
				String(image).trim() === '') {
				console.log('图片URL为空或异常，使用默认图片');
				return '/static/default-product.png';
			}
			
			// 转换为字符串并去除空白
			const imageStr = String(image).trim();
			
			// 如果是完整URL，直接返回
			if (imageStr.startsWith('http://') || imageStr.startsWith('https://')) {
				return imageStr;
			}
			
			// 如果是本地路径（以/static开头），直接返回
			if (imageStr.startsWith('/static/') || imageStr.startsWith('./static/')) {
				return imageStr.startsWith('./') ? imageStr.substring(2) : imageStr;
			}
			
			// 如果路径不以/开头，添加/
			const imagePath = imageStr.startsWith('/') ? imageStr : `/${imageStr}`;
			
			// 拼接基础URL
			const fullUrl = `${this.baseURL}${imagePath}`;
			console.log(`图片URL转换: ${image} => ${fullUrl}`);
			return fullUrl;
		},

			// 加入购物车
			addToCart() {
				console.log('添加商品到购物车:', this.product.id);
				
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				const userInfo = uni.getStorageSync('userInfo');
				
				if (!token || !userInfo) {
					uni.showModal({
						title: '提示',
						content: '请先登录后再加入购物车',
						confirmText: '去登录',
						cancelText: '取消',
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
				
				// 检查商品信息是否完整
				if (!this.product.id) {
					uni.showToast({
						title: '商品信息错误',
						icon: 'none'
					});
					return;
				}
				
				// 检查库存
				if (this.product.stock !== undefined && this.product.stock <= 0) {
					uni.showToast({
						title: '商品已售罄',
						icon: 'none'
					});
					return;
				}
				
				// 显示加载中
				uni.showLoading({
					title: '添加中...',
					mask: true
				});
				
				// 调用API添加到购物车
				api.cart.addToCart(this.product.id, 1)
					.then(res => {
						console.log('加入购物车API响应:', res);
						uni.hideLoading();
						
						if (res.code === 200) {
							// 成功提示
				uni.showToast({
					title: '已加入购物车',
								icon: 'success',
								duration: 1500
							});
							
							// 更新购物车数量
							this.cartCount += 1;
							
						} else {
							// 处理业务错误
							let errorMsg = '添加失败';
							if (res.message) {
								errorMsg = res.message;
							} else if (res.msg) {
								errorMsg = res.msg;
							}
							
							uni.showToast({
								title: errorMsg,
								icon: 'none',
								duration: 2000
							});
						}
					})
					.catch(err => {
						console.error('加入购物车失败:', err);
						uni.hideLoading();
						
						// 处理网络错误
						let errorMsg = '网络错误，请稍后重试';
						
						if (err.response) {
							// 服务器返回了错误状态码
							if (err.response.status === 401) {
								errorMsg = '登录已失效，请重新登录';
								// 清除本地存储的用户信息
								uni.removeStorageSync('token');
								uni.removeStorageSync('userInfo');
								
								uni.showModal({
									title: '提示',
									content: errorMsg,
									confirmText: '去登录',
									showCancel: false,
									success: () => {
										uni.navigateTo({
											url: '/pages/login/login'
										});
									}
								});
								return;
							} else if (err.response.status === 404) {
								errorMsg = '商品不存在';
							} else if (err.response.status === 400) {
								errorMsg = err.response.data?.message || '请求参数错误';
							}
						} else if (err.message) {
							errorMsg = err.message;
						}
						
						uni.showToast({
							title: errorMsg,
							icon: 'none',
							duration: 2000
						});
					});
			},

			// 立即购买
			buyNow() {
				console.log('立即购买商品:', this.product.id);
				
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				const userInfo = uni.getStorageSync('userInfo');
				
				if (!token || !userInfo) {
					uni.showModal({
						title: '提示',
						content: '请先登录后再购买',
						confirmText: '去登录',
						cancelText: '取消',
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
				
				// 检查商品信息是否完整
				if (!this.product.id || !this.product.name || !this.product.price) {
					uni.showToast({
						title: '商品信息不完整',
						icon: 'none'
					});
					return;
				}
				
				// 检查库存
				if (this.product.stock !== undefined && this.product.stock <= 0) {
					uni.showToast({
						title: '商品已售罄',
						icon: 'none'
					});
					return;
				}
				
				// 创建一个临时的购物项
				const item = {
					id: this.product.id,
					name: this.product.name,
					price: this.product.price,
					image: this.product.image,
					quantity: 1,
					selected: true,
					stock: this.product.stock || 999
				};
				
				try {
				// 将商品数据转换为 JSON 字符串
					const itemStr = encodeURIComponent(JSON.stringify([item]));
				
				// 跳转到结算页面
				uni.navigateTo({
					url: `/pages/mall/checkout?items=${itemStr}`
					});
				} catch (error) {
					console.error('跳转结算页面失败:', error);
					uni.showToast({
						title: '跳转失败，请稍后重试',
						icon: 'none'
					});
				}
			},

			// 加载购物车数量
			loadCartCount() {
				console.log('开始加载购物车数量...');
				
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				if (!token) {
					console.log('用户未登录，购物车数量设为0');
					this.cartCount = 0;
					return;
				}
				
				api.cart.getCartCount()
					.then(res => {
						console.log('购物车数量API响应:', res);
						if (res.code === 200 && res.data !== undefined) {
							this.cartCount = res.data;
							console.log('购物车数量处理完成:', this.cartCount);
						} else {
							console.warn('购物车数量响应异常:', res);
							this.handleCartCountError();
						}
					})
					.catch(err => {
						console.error('获取购物车数量失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						this.handleCartCountError();
					});
			},
			
			// 处理购物车数量加载失败的情况
			handleCartCountError() {
				console.log('购物车数量获取失败，设为0');
				this.cartCount = 0;
			},
			
			// 检查收藏状态
			checkFavoriteStatus() {
				console.log('检查收藏状态...');
				
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				if (!token) {
					console.log('用户未登录，收藏状态设为false');
					this.isFavorite = false;
					return;
				}
				
				// 调用API检查收藏状态
				api.favorites.checkFavoriteStatus(this.productId)
					.then(res => {
						console.log('收藏状态API响应:', res);
						if (res.code === 200) {
							this.isFavorite = res.data;
							console.log('当前商品收藏状态:', this.isFavorite);
						}
					})
					.catch(err => {
						console.error('获取收藏状态失败:', err);
						this.isFavorite = false;
					});
			},
			
			// 切换收藏状态
			toggleFavorite() {
				console.log('切换收藏状态');
				
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				const userInfo = uni.getStorageSync('userInfo');
				
				if (!token || !userInfo) {
					uni.showModal({
						title: '提示',
						content: '请先登录后再收藏',
						confirmText: '去登录',
						cancelText: '取消',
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
				
				// 显示加载中
				uni.showLoading({
					title: this.isFavorite ? '取消收藏...' : '收藏中...',
					mask: true
				});
				
				// 根据当前状态调用不同的API
				const apiCall = this.isFavorite 
					? api.favorites.deleteFavorite(this.productId) 
					: api.favorites.addFavorite(this.productId);
				
				apiCall.then(res => {
					uni.hideLoading();
					console.log('收藏操作响应:', res);
					
					if (res.code === 200) {
						// 更新收藏状态
						this.isFavorite = !this.isFavorite;
						
						// 显示提示
						uni.showToast({
							title: this.isFavorite ? '收藏成功' : '已取消收藏',
							icon: 'success'
						});
					} else {
						uni.showToast({
							title: res.message || '操作失败',
							icon: 'none'
						});
					}
				}).catch(err => {
					uni.hideLoading();
					console.error('收藏操作失败:', err);
					
					uni.showToast({
						title: '操作失败，请稍后重试',
						icon: 'none'
					});
				});
			},
			
			// 格式化显示文本，防止显示undefined
			formatDisplayText(value, defaultValue = '') {
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined' || 
					String(value).trim() === '') {
					return defaultValue;
				}
				return String(value).trim();
			},
			
			// 格式化价格显示
			formatPrice(price) {
				if (price === null || price === undefined || 
					price === 'null' || price === 'undefined') {
					return '0.00';
				}
				const num = parseFloat(price);
				if (isNaN(num)) {
					return '0.00';
				}
				return num.toFixed(2);
			},
			
			// 格式化数字显示
			formatNumber(value) {
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined') {
					return 0;
				}
				const num = parseInt(value);
				return isNaN(num) ? 0 : num;
			},
			
			// 格式化评分显示
			formatRating(rating) {
				if (rating === null || rating === undefined || 
					rating === 'null' || rating === 'undefined') {
					return 5;
				}
				const num = parseFloat(rating);
				if (isNaN(num)) {
					return 5;
				}
				return Math.max(0, Math.min(5, num)); // 限制在0-5之间
			},
			
			// 检查详情内容是否有效
			hasValidDetails(details) {
				if (!details || details === null || details === undefined || 
					details === 'null' || details === 'undefined') {
					return false;
				}
				const content = String(details).trim();
				return content.length > 0 && content !== '暂无详细信息';
			},
			
			// 图片加载错误处理
			onImageError(event) {
				console.warn('图片加载失败:', event);
				// 可以在这里设置默认图片或显示占位符
			},
			
			// 增强的数据验证和修复
			validateAndFixProductData(data) {
				console.log('=== 开始验证和修复商品数据 ===');
				console.log('原始数据:', JSON.stringify(data, null, 2));
				
				// 基础数据验证
				const validatedData = {};
				
				// ID验证
				validatedData.id = this.validateId(data.id) || this.productId;
				
				// 名称验证
				validatedData.name = this.validateString(data.name, '商品名称');
				if (validatedData.name === '商品名称') {
					validatedData.name = `商品 ${this.productId}`;
				}
				
				// 价格验证
				validatedData.price = this.validatePrice(data.price);
				
				// 描述验证
				validatedData.description = this.validateString(data.description, '暂无描述');
				
				// 详情验证
				validatedData.details = this.validateString(data.details, '');
				
				// 评分验证
				validatedData.rating = this.validateRating(data.rating);
				
				// 销量验证
				validatedData.sales = this.validateNumber(data.sales, 0);
				
				// 库存验证
				validatedData.stock = this.validateNumber(data.stock, 999);
				
				// 分类验证
				validatedData.category = this.validateString(data.category, '');
				validatedData.categoryId = this.validateId(data.categoryId || data.category_id);
				
				// 创建时间验证
				validatedData.createTime = this.validateString(data.createTime || data.create_time, '');
				
				// 图片验证
				validatedData.image = this.validateImageUrl(data.image);
				
				console.log('验证后数据:', JSON.stringify(validatedData, null, 2));
				console.log('=== 数据验证和修复完成 ===');
				
				return validatedData;
			},
			
			// 验证字符串字段
			validateString(value, defaultValue = '') {
				// 处理各种异常值
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined' ||
					value === '[object Object]' || value === '[object Array]') {
					return defaultValue;
				}
				
				// 如果是对象或数组，尝试转换
				if (typeof value === 'object') {
					return defaultValue;
				}
				
				const str = String(value).trim();
				return str === '' ? defaultValue : str;
			},
			
			// 验证数字字段
			validateNumber(value, defaultValue = 0) {
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined') {
					return defaultValue;
				}
				
				const num = parseInt(value);
				return isNaN(num) || num < 0 ? defaultValue : num;
			},
			
			// 验证价格字段
			validatePrice(value, defaultValue = 0) {
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined') {
					return defaultValue;
				}
				
				const num = parseFloat(value);
				return isNaN(num) || num < 0 ? defaultValue : num;
			},
			
			// 验证评分字段
			validateRating(value, defaultValue = 5) {
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined') {
					return defaultValue;
				}
				
				const num = parseFloat(value);
				if (isNaN(num)) return defaultValue;
				return Math.max(0, Math.min(5, num)); // 限制在0-5之间
			},
			
			// 验证ID字段
			validateId(value) {
				if (value === null || value === undefined || 
					value === 'null' || value === 'undefined') {
					return null;
				}
				
				const num = parseInt(value);
				return isNaN(num) || num <= 0 ? null : num;
			},
			
			// 验证图片URL
			validateImageUrl(value) {
				if (!value || value === null || value === undefined || 
					value === 'null' || value === 'undefined' ||
					String(value).trim() === '') {
					return '/static/default-product.png';
				}
				
				return String(value).trim();
			},
			
			// 最终数据完整性检查
			performFinalDataCheck() {
				console.log('=== 开始最终数据完整性检查 ===');
				
				const issues = [];
				
				// 检查所有可能显示undefined的字段
				if (!this.product.name || this.product.name === 'undefined' || this.product.name.includes('undefined')) {
					issues.push('商品名称异常');
					this.product.name = `商品 ${this.productId}`;
				}
				
				if (this.product.price === undefined || this.product.price === 'undefined') {
					issues.push('商品价格异常');
					this.product.price = 0;
				}
				
				if (this.product.description === undefined || this.product.description === 'undefined') {
					issues.push('商品描述异常');
					this.product.description = '暂无描述';
				}
				
				if (this.product.rating === undefined || this.product.rating === 'undefined') {
					issues.push('商品评分异常');
					this.product.rating = 5;
				}
				
				if (this.product.sales === undefined || this.product.sales === 'undefined') {
					issues.push('商品销量异常');
					this.product.sales = 0;
				}
				
				if (this.product.stock === undefined || this.product.stock === 'undefined') {
					issues.push('商品库存异常');
					this.product.stock = 999;
				}
				
				if (!this.product.image || this.product.image === 'undefined') {
					issues.push('商品图片异常');
					this.product.image = '/static/default-product.png';
				}
				
				if (issues.length > 0) {
					console.warn('数据完整性检查发现问题:', issues);
					// 在生产环境向服务器报告数据问题
					this.reportDataIssues(issues);
				} else {
					console.log('数据完整性检查通过');
				}
				
				// 强制刷新数据绑定
				this.$nextTick(() => {
					this.$forceUpdate();
				});
				
				console.log('=== 最终数据完整性检查完成 ===');
			},
			
			// 报告数据问题（用于收集生产环境问题）
			reportDataIssues(issues) {
				try {
					console.log('向服务器报告数据问题:', {
						productId: this.productId,
						issues: issues,
						userAgent: navigator.userAgent,
						timestamp: new Date().toISOString(),
						env: process.env.NODE_ENV
					});
					
					// 这里可以添加实际的错误报告逻辑
					// 比如调用错误收集API
				} catch (error) {
					console.error('报告数据问题失败:', error);
				}
			}
		}
	}
</script>

<style lang="scss">
	.detail-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		position: relative;
		display: flex;
		flex-direction: column; /* 使用flex布局确保内容填充整个容器 */

		.header {
			position: fixed;
			left: 0;
			right: 0;
			top: 0;
			z-index: 100;
			height: 88rpx;
			background: linear-gradient(135deg, #2196F3, #1976D2);
			display: flex;
			align-items: center;
			padding: 0 30rpx;
			box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);

			.back-btn {
				width: 60rpx;
				height: 60rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				background: rgba(255, 255, 255, 0.2);
				border-radius: 50%;
				margin-right: 10rpx;
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.92);
					background: rgba(255, 255, 255, 0.3);
				}
			}

			.title {
				flex: 1;
				text-align: center;
				font-size: 32rpx;
				font-weight: bold;
				color: #fff;
				text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
				letter-spacing: 1px;
			}
		}
		
		.loading-container {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			height: 100vh;
			
			.loading-spinner {
				width: 60rpx;
				height: 60rpx;
				border: 6rpx solid #f3f3f3;
				border-top: 6rpx solid #2196F3;
				border-radius: 50%;
				animation: spin 1s linear infinite;
			}
			
			.loading-text {
				margin-top: 20rpx;
				color: #666;
				font-size: 28rpx;
			}
		}

		.content {
			flex: 1;
			background-color: #f5f5f5;
			padding-bottom: 0;
			margin-top: -20rpx; /* 向上移动内容区域 */

			.product-image {
				position: relative;
				width: 100%;
				height: 750rpx;
				box-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.15);
				overflow: hidden;
				border-radius: 0 0 30rpx 30rpx; /* 添加底部圆角 */
				margin-top: -10rpx; /* 向上移动图片 */

				image {
					width: 100%;
					height: 100%;
					object-fit: cover;
					transition: transform 0.5s ease;
					
					&:active {
						transform: scale(1.03);
					}
				}

				.new-tag {
					position: absolute;
					top: 40rpx;
					right: 30rpx;
					width: 90rpx;
					height: 90rpx;
					border-radius: 50%;
					background: linear-gradient(135deg, #90CAF9, #2196F3);
					display: flex;
					align-items: center;
					justify-content: center;
					color: #fff;
					font-size: 26rpx;
					font-weight: bold;
					box-shadow: 0 6rpx 16rpx rgba(33, 150, 243, 0.5);
					animation: float 3s ease-in-out infinite;
					z-index: 10;
					text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
					border: 2rpx solid rgba(255, 255, 255, 0.8);
					letter-spacing: 1px;
					transform: rotate(-5deg);
					
					&::after {
						content: '新品';
						transform: scale(0.9);
					}
				}
			}

			.product-info {
				background-color: #fff;
				padding: 30rpx;
				margin-bottom: 20rpx;
				border-radius: 0 0 20rpx 20rpx;
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);

				.product-name-container {
					display: flex;
					align-items: flex-start;
					justify-content: space-between;
					margin-bottom: 20rpx;
					gap: 20rpx;
					
					.product-name {
						font-size: 36rpx;
						font-weight: bold;
						color: #212121;
						line-height: 1.4;
						flex: 1;
					}
					
					.ar-try-btn {
						display: flex;
						align-items: center;
						justify-content: center;
						background: linear-gradient(135deg, #FF6B35, #FF8A50);
						border-radius: 20rpx;
						padding: 10rpx 16rpx;
						transition: all 0.3s ease;
						box-shadow: 0 4rpx 12rpx rgba(255, 107, 53, 0.3);
						position: relative;
						overflow: hidden;
						flex-shrink: 0;
						margin-top: 2rpx;
						
						&::before {
							content: '';
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							bottom: 0;
							background: linear-gradient(45deg, transparent 30%, rgba(255, 255, 255, 0.2) 50%, transparent 70%);
							transform: translateX(-100%);
							transition: transform 0.6s ease;
						}
						
						&:active {
							transform: scale(0.95);
							box-shadow: 0 2rpx 8rpx rgba(255, 107, 53, 0.4);
							
							&::before {
								transform: translateX(100%);
							}
						}
						
						.ar-try-text {
							font-size: 22rpx;
							color: #fff;
							font-weight: 600;
							margin-left: 4rpx;
							text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
							white-space: nowrap;
						}
					}
				}

				.product-price {
					display: flex;
					align-items: center;
					justify-content: space-between;
					margin-bottom: 20rpx;

					.price {
						font-size: 48rpx;
						color: #FF9800;
						font-weight: bold;
						text-shadow: 0 1px 1px rgba(255, 152, 0, 0.2);
						transform: scale(1);
						transition: transform 0.3s ease;
						
						&:active {
							transform: scale(1.05);
						}
					}

					.sales {
						font-size: 24rpx;
						color: #9E9E9E;
						background: rgba(0, 0, 0, 0.03);
						padding: 4rpx 16rpx;
						border-radius: 20rpx;
					}
				}

				.product-rating {
					display: flex;
					align-items: center;
					background: #FFF8E1;
					padding: 10rpx 20rpx;
					border-radius: 30rpx;
					display: inline-flex;

					.rating-text {
						font-size: 24rpx;
						color: #FF9800;
						margin-left: 10rpx;
						font-weight: 500;
					}
				}
			}

			.product-desc,
			.product-details {
				background-color: #fff;
				padding: 30rpx;
				margin-bottom: 20rpx;
				border-radius: 20rpx;
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);

				.section-title {
					font-size: 30rpx;
					font-weight: bold;
					color: #212121;
					margin-bottom: 20rpx;
					position: relative;
					padding-left: 20rpx;

					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 6rpx;
						height: 24rpx;
						background: linear-gradient(to bottom, #2196F3, #1976D2);
						border-radius: 3rpx;
					}
				}

				.desc-content {
					font-size: 28rpx;
					color: #616161;
					line-height: 1.6;
					padding: 20rpx;
					background: linear-gradient(to bottom, #f9f9f9, #ffffff);
					border-radius: 12rpx;
				}

				.details-content {
					font-size: 28rpx;
					color: #616161;
					line-height: 1.6;
					padding: 20rpx;
					background: linear-gradient(to bottom, #f9f9f9, #ffffff);
					border-radius: 12rpx;
					
					/* HTML内容样式优化 */
					p {
						margin-bottom: 20rpx;
						line-height: 1.8;
					}
					
					img {
						max-width: 100%;
						height: auto;
						display: block;
						margin: 20rpx 0;
						border-radius: 8rpx;
						box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
						transition: opacity 0.3s ease;
					}
					
					h1, h2, h3, h4, h5, h6 {
						color: #212121;
						margin: 30rpx 0 20rpx 0;
						font-weight: bold;
					}
					
					ul, ol {
						padding-left: 30rpx;
						margin-bottom: 20rpx;
					}
					
					li {
						margin-bottom: 10rpx;
					}
					
					strong, b {
						color: #212121;
						font-weight: bold;
					}
				}
			}

			.recommend-products {
				background-color: #fff;
				padding: 30rpx;
				border-radius: 20rpx 20rpx 0 0;
				position: relative;
				margin-bottom: 20rpx;

				.section-title {
					font-size: 30rpx;
					font-weight: bold;
					color: #212121;
					margin-bottom: 20rpx;
					position: relative;
					padding-left: 20rpx;

					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 6rpx;
						height: 24rpx;
						background: linear-gradient(to bottom, #2196F3, #1976D2);
						border-radius: 3rpx;
					}
				}
				
				.recommend-list {
					white-space: nowrap;
					margin: 0 -10rpx;

					.recommend-item {
						display: inline-block;
						width: 240rpx;
						margin: 0 10rpx;
						border-radius: 12rpx;
						overflow: hidden;
						background-color: #fff;
						box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.08);
						transition: transform 0.3s ease;
						border: 1px solid transparent;
						position: relative;
						
						&:before {
							content: '';
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							bottom: 0;
							border-radius: 12rpx;
							border: 2px solid transparent;
							background: linear-gradient(to bottom right, #2196F3, #FF9800) border-box;
							-webkit-mask: linear-gradient(#fff 0 0) padding-box, linear-gradient(#fff 0 0);
							-webkit-mask-composite: xor;
							mask-composite: exclude;
							opacity: 0.6;
							z-index: 1;
						}
						
						&:active {
							transform: translateY(-6rpx);
						}

						image {
							width: 100%;
							height: 240rpx;
							object-fit: cover;
						}

						.recommend-info {
							padding: 16rpx;
							position: relative;
							z-index: 2;

							.recommend-name {
								font-size: 26rpx;
								color: #212121;
								margin-bottom: 8rpx;
								white-space: nowrap;
								overflow: hidden;
								text-overflow: ellipsis;
							}

							.recommend-price {
								font-size: 28rpx;
								color: #FF9800;
								font-weight: 600;
							}
						}
					}
				}
				
				.scroll-indicator {
					display: flex;
					justify-content: center;
					margin-top: 20rpx;
					
					.indicator-dot {
						width: 16rpx;
						height: 6rpx;
						border-radius: 3rpx;
						background-color: #e0e0e0;
						margin: 0 4rpx;
						transition: all 0.3s ease;
						
						&.active {
							width: 24rpx;
							background-color: #2196F3;
						}
					}
				}
			}
			
			/* 添加底部安全区域块 */
			.safe-area-block {
				height: 120rpx;
				background-color: transparent;
			}
		}

		.bottom-bar {
			position: fixed;
			left: 0;
			right: 0;
			bottom: 0;
			height: 100rpx;
			margin-bottom: 0; /* 确保底部没有额外边距 */
			padding-bottom: env(safe-area-inset-bottom); /* 使用安全区域内边距替代边距 */
			background-color: #fff;
			box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
			z-index: 99;

			.action-buttons {
				display: flex;
				align-items: center;
				height: 100%;
				padding: 0 30rpx;

				.action-item {
					display: flex;
					flex-direction: column;
					align-items: center;
					margin-right: 40rpx;
					position: relative;
					transition: transform 0.2s ease;
					
					&:active {
						transform: scale(0.95);
					}

					.cart-icon {
						position: relative;
						
						.cart-badge {
							position: absolute;
							top: -8rpx;
							right: -8rpx;
							background: linear-gradient(135deg, #FF5252, #FF9800);
							color: #fff;
							font-size: 20rpx;
							min-width: 32rpx;
							height: 32rpx;
							line-height: 32rpx;
							text-align: center;
							border-radius: 16rpx;
							padding: 0 6rpx;
							border: 2rpx solid #fff;
							box-sizing: border-box;
							animation: bounce 1s ease infinite;
						}
					}

					text {
						font-size: 22rpx;
						color: #616161;
						margin-top: 4rpx;
					}
				}

				.buy-now {
					flex: 1;
					height: 72rpx;
					line-height: 72rpx;
					background: linear-gradient(to right, #2196F3, #0D47A1);
					color: #fff;
					font-size: 28rpx;
					border-radius: 36rpx;
					text-align: center;
					margin: 0;
					padding: 0;
					border: none;
					font-weight: bold;
					letter-spacing: 2rpx;
					position: relative;
					overflow: hidden;
					box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.3);
					animation: pulse 2s infinite;
					
					&:after {
						content: '';
						position: absolute;
						top: 0;
						left: 0;
						width: 100%;
						height: 100%;
						background: rgba(255, 255, 255, 0.1);
						transform: translateX(-100%);
					}
					
					&:active {
						transform: scale(0.98);
						box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
						
						&:after {
							transform: translateX(0);
							transition: transform 0.3s ease;
						}
					}
				}
			}
		}

		@keyframes spin {
			0% { transform: rotate(0deg); }
			100% { transform: rotate(360deg); }
		}
		
		@keyframes bounce {
			0%, 100% { transform: scale(1); }
			50% { transform: scale(1.1); }
		}
		
		@keyframes pulse {
			0% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0.4); }
			70% { box-shadow: 0 0 0 10rpx rgba(33, 150, 243, 0); }
			100% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0); }
		}

		@keyframes float {
			0% { transform: translateY(0) rotate(-5deg); }
			50% { transform: translateY(-6rpx) rotate(-5deg); }
			100% { transform: translateY(0) rotate(-5deg); }
		}
	}
</style>