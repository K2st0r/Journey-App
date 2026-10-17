<template>
	<view class="search-container">
		<!-- 搜索栏 -->
		<view class="search-header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="search-box">
				<uni-icons type="search" size="18" color="#2196F3"></uni-icons>
				<input type="text" v-model="searchText" placeholder="搜索商品" confirm-type="search" @confirm="onSearch" focus />
				<uni-icons v-if="searchText" type="clear" size="18" color="#2196F3" @tap="clearSearch"></uni-icons>
			</view>
			<text class="cancel-btn" @tap="goBack">取消</text>
		</view>

		<!-- 搜索内容区域 -->
		<view class="search-content" :style="{ paddingTop: (statusBarHeight + 44) + 'px' }">
		<!-- 搜索历史 -->
			<view class="history-section" v-if="!searchText && (searchHistory.length > 0 || showEmptyHistory)">
			<view class="section-header">
				<view class="section-title">
				<text>搜索历史</text>
				</view>
				<uni-icons type="trash" size="18" color="#2196F3" @tap="clearHistory"></uni-icons>
			</view>
				<view class="history-list" v-if="searchHistory.length > 0">
					<view class="history-item" v-for="(item, index) in searchHistory" :key="index" @tap="useHistoryItem(item)"
					:style="{ animationDelay: index * 0.05 + 's' }">
					<uni-icons type="search" size="14" color="#2196F3"></uni-icons>
						<text>{{ item }}</text>
					</view>
				</view>
				<view class="empty-history" v-else>
					<text>暂无搜索历史</text>
				</view>
			</view>
			
			<!-- 热门搜索推荐 -->
			<view class="recommend-section" v-if="!searchText && hotSearches.length > 0">
				<view class="section-header">
					<view class="section-title">
					<text>热门搜索</text>
					</view>
				</view>
				<view class="recommend-list">
					<view class="recommend-item" v-for="(item, index) in hotSearches" :key="index" 
						@tap="useHistoryItem(item)"
						:class="{'hot-item': index < 3}">
						<text class="rank-num">{{ index + 1 }}</text>
						<text class="keyword">{{ item }}</text>
						<text class="hot-label" v-if="index < 3">热门</text>
					</view>
				</view>
			</view>
			
			<!-- 搜索联想 -->
			<view class="suggestion-section" v-if="searchText && suggestions.length > 0">
				<view class="suggestion-item" v-for="(item, index) in suggestions" :key="index" @tap="useHistoryItem(item)">
					<uni-icons type="search" size="16" color="#2196F3"></uni-icons>
					<text>{{ item }}</text>
				</view>
			</view>
		</view>

		<!-- 搜索结果 -->
		<scroll-view v-if="searchText && searchResults.length > 0" class="search-results" scroll-y="true" 
			:style="{ height: `calc(100vh - ${statusBarHeight + 88}px)`, top: (statusBarHeight + 44) + 'px' }"
			@scrolltolower="loadMore"
			refresher-enabled
			@refresherrefresh="onRefresh"
			:refresher-triggered="isRefreshing">
			
			<!-- 返回搜索按钮 -->
			<view class="back-to-search" @tap="clearSearch">
				<uni-icons type="back" size="14" color="#2196F3"></uni-icons>
				<text>返回搜索</text>
			</view>
			
			<view class="result-list">
				<view class="product-item" v-for="(item, index) in searchResults" :key="index" @tap="goToDetail(item.id)">
					<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view class="product-info">
						<view class="product-name">{{ item.name }}</view>
						<view class="product-desc">{{ item.description }}</view>
						<view class="product-price">
							<text class="price">¥{{ item.price }}</text>
							<text class="sales">已售 {{ item.sales }}</text>
						</view>
					</view>
				</view>
			</view>

			<!-- 加载状态 -->
			<view class="loading-more" v-if="isLoading">
				<uni-icons type="spinner-cycle" size="20" color="#2196F3"></uni-icons>
				<text>加载中...</text>
			</view>
			<view class="no-more" v-if="noMore">没有更多商品了</view>
		</scroll-view>
		
		<!-- 空结果提示 -->
		<view class="empty-result" v-if="searchText && searchResults.length === 0 && !isLoading && !suggestions.length"
			:style="{ paddingTop: (statusBarHeight + 120) + 'px' }">
				<image src="/static/mall/empty.png" mode="aspectFit"></image>
				<text>暂无相关商品</text>
				<view class="ocean-decoration"></view>
			</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'
	const MAX_HISTORY = 10

	export default {
		data() {
			return {
				statusBarHeight: 0,
				searchText: '',
				searchHistory: [],
				searchResults: [],
				page: 1,
				pageSize: 10,
				isLoading: false,
				noMore: false,
				isRefreshing: false,
				baseURL: 'https://api.zwolno.icu',
				// 热门搜索推荐 (将从服务器获取)
				hotSearches: [],
				// 是否显示空的历史记录区域
				showEmptyHistory: true,
				// 搜索联想
				suggestions: [],
				// 是否在搜索结果页面
				isInSearchResults: false
			}
		},
		onLoad() {
			console.log('===== 搜索页面初始化 =====');
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			console.log('设备信息:', systemInfo);

			// 加载搜索历史
			this.loadSearchHistory();
			
			// 加载热门搜索词
			this.loadHotSearches();
		},
		// 监听系统返回按钮
		onBackPress() {
			console.log('触发系统返回按钮, 搜索状态:', {
				hasSearchText: !!this.searchText,
				hasResults: this.searchResults.length > 0,
				isInSearchResults: this.isInSearchResults
			});
			
			// 如果有搜索文本且有搜索结果，拦截返回事件，回到搜索初始页面
			if (this.searchText && (this.searchResults.length > 0 || this.suggestions.length > 0)) {
				console.log('拦截返回事件，清空搜索结果');
				this.clearSearch();
				// 返回true表示已经处理了返回事件，不再执行默认的返回操作
				return true;
			}
			
			// 否则执行默认返回行为（返回商城页面）
			console.log('执行默认返回操作');
			return false;
		},
		watch: {
			searchText(newValue) {
				// 当搜索文本变化时，更新搜索联想
				if (newValue) {
					this.updateSuggestions(newValue);
				} else {
					this.suggestions = [];
				}
			}
		},
		methods: {
			// 更新搜索联想
			updateSuggestions(keyword) {
				console.log('更新搜索联想:', keyword);
				if (!keyword) return;
				
				// 模拟API调用获取搜索联想
				// 实际应用中可以调用后端API
				const relatedKeywords = this.getRelatedKeywords(keyword);
				this.suggestions = relatedKeywords;
			},
			
			// 获取相关关键词（模拟）
			getRelatedKeywords(keyword) {
				console.log('获取相关关键词:', keyword);
				// 根据当前输入的关键词生成相关联想
				const allKeywords = [...this.hotSearches, '古建筑模型', '晋祠纪念品', '皮影戏', '传统工艺', '特色小吃'];
				
				// 过滤出包含关键词的词条
				return allKeywords
					.filter(item => item.includes(keyword))
					.slice(0, 5);
			},
			
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},

			// 清空搜索框
			clearSearch() {
				this.searchText = '';
				this.searchResults = [];
				this.suggestions = [];
				this.isInSearchResults = false; // 重置状态标记
				
				// 清空搜索框后重新加载搜索历史
				console.log('清空搜索框，重新加载搜索历史');
				this.loadSearchHistory();
			},

			// 加载搜索历史
			loadSearchHistory() {
				try {
					const history = uni.getStorageSync('searchHistory');
					console.log('从本地存储读取历史:', history);
					this.searchHistory = history ? JSON.parse(history) : [];
					console.log('加载搜索历史完成:', this.searchHistory);
				} catch (e) {
					console.error('加载搜索历史失败:', e);
					this.searchHistory = [];
				}
			},

			// 保存搜索历史
			saveSearchHistory(keyword) {
				if (!keyword) return;
				
				let history = this.searchHistory;
				// 移除已存在的相同关键词
				history = history.filter(item => item !== keyword);
				// 添加到开头
				history.unshift(keyword);
				// 限制数量
				if (history.length > MAX_HISTORY) {
					history = history.slice(0, MAX_HISTORY);
				}
				
				this.searchHistory = history;
				// 保存到本地存储
				uni.setStorageSync('searchHistory', JSON.stringify(history));
				console.log('保存搜索历史:', history);
			},

			// 清空搜索历史
			clearHistory() {
				uni.showModal({
					title: '提示',
					content: '确定要清空搜索历史吗？',
					success: (res) => {
						if (res.confirm) {
							this.searchHistory = [];
							uni.removeStorageSync('searchHistory');
							console.log('清空搜索历史成功');
							// 保持显示空的历史记录区域
							this.showEmptyHistory = true;
						}
					}
				});
			},

			// 使用历史记录项
			useHistoryItem(keyword) {
				console.log('使用搜索词:', keyword);
				this.searchText = keyword;
				this.onSearch();
			},

			// 搜索商品
			onSearch() {
				if (!this.searchText.trim()) return;
				
				console.log('开始搜索:', this.searchText);
				this.page = 1;
				this.noMore = false;
				this.suggestions = []; // 清空联想
				this.saveSearchHistory(this.searchText);
				this.loadSearchResults();
				// 标记当前在搜索结果页面
				this.isInSearchResults = true;
			},

			// 下拉刷新
			async onRefresh() {
				console.log('下拉刷新');
				this.isRefreshing = true;
				this.page = 1;
				await this.loadSearchResults();
				this.isRefreshing = false;
			},

			// 加载搜索结果
			async loadSearchResults() {
				if (this.isLoading) return;

				try {
					this.isLoading = true;
					console.log(`搜索商品: 关键词="${this.searchText}", 页码=${this.page}, 每页数量=${this.pageSize}`);
					
					// 调用API搜索商品
					await api.product.searchProducts(this.searchText, this.page, this.pageSize)
						.then(res => {
							console.log('搜索结果API响应:', res);
							if (res.code === 200 && res.data) {
								const list = res.data.list || [];
								const total = res.data.total || 0;
								const hasMore = this.page * this.pageSize < total;
								
								console.log(`API返回商品数量: ${list.length}, 总数: ${total}`);
								
								// 如果是第一页，替换数据，否则追加数据
								if (this.page === 1) {
									this.searchResults = list;
								} else {
									this.searchResults = [...this.searchResults, ...list];
								}
								
								// 更新是否还有更多数据的状态
								this.noMore = !hasMore;
								
								// 如果还有更多数据，页码加1
								if (hasMore) {
									this.page++;
								}
							} else {
								console.warn('搜索响应异常:', res);
								uni.showToast({
									title: res.message || '搜索失败',
									icon: 'none'
								});
								
								// 如果是第一页且没有数据，显示空结果
								if (this.page === 1) {
									this.searchResults = [];
								}
							}
						})
						.catch(err => {
							console.error('搜索商品失败:', err);
							console.log('错误详情:', err.response || err.message || err);
							uni.showToast({
								title: '搜索失败，请重试',
								icon: 'none'
							});
							
							// 使用模拟数据（在API调用失败时）
							this.useMockData();
						});
				} finally {
					this.isLoading = false;
				}
			},
			
			// 使用模拟数据（API请求失败时的备选方案）
			useMockData() {
				console.log('使用模拟搜索数据');
				// 根据关键词模拟搜索结果
				const mockResults = [];
				const count = this.page === 1 ? 8 : 5; // 第一页8条，后续每页5条
				
				for (let i = 0; i < count; i++) {
						mockResults.push({
						id: (this.page - 1) * 10 + i + 100,
						name: `${this.searchText}相关商品 ${i+1}`,
						description: `这是与"${this.searchText}"相关的商品描述信息`,
						price: Math.floor(Math.random() * 300) + 9.9,
						sales: Math.floor(Math.random() * 1000),
						image: `/static/mall/product-${Math.floor(Math.random() * 5) + 1}.jpg`
					});
					}

				// 如果是第一页，替换数据，否则追加数据
					if (this.page === 1) {
					this.searchResults = mockResults;
					} else {
					this.searchResults = [...this.searchResults, ...mockResults];
					}

				// 模拟第3页后没有更多数据
				this.noMore = this.page >= 3;
					if (!this.noMore) {
					this.page++;
				}
			},

			// 加载更多
			loadMore() {
				if (!this.isLoading && !this.noMore) {
					console.log('触发加载更多');
					this.loadSearchResults();
				}
			},

			// 跳转到商品详情
			goToDetail(id) {
				console.log('跳转到商品详情:', id);
				uni.navigateTo({
					url: `/pages/mall/detail?id=${id}`
				});
			},
			
			// 处理图片URL
			getImageUrl(image) {
				if (!image) {
					return '/static/default-product.png';
				}
				
				// 如果是完整URL，直接返回
				if (image.startsWith('http')) return image;
				
				// 如果是本地路径（以/static开头），直接返回
				if (image.startsWith('/static')) return image;
				
				// 否则拼接基础URL
				return `${this.baseURL}${image}`;
			},

			// 加载热门搜索词
			loadHotSearches() {
				console.log('加载热门搜索词');
				
				// 调用API获取热门商品
				api.product.getHotProducts(10)
					.then(res => {
						console.log('热门商品API响应:', res);
						if (res.code === 200 && res.data && res.data.list) {
							// 从热门商品中提取名称作为搜索词
							const hotProducts = res.data.list || [];
							this.hotSearches = hotProducts
								.map(item => item.name)
								.filter((name, index, self) => self.indexOf(name) === index) // 去重
								.slice(0, 9); // 最多显示9个
							
							console.log('热门搜索词加载完成:', this.hotSearches);
						} else {
							console.warn('热门商品响应异常:', res);
							this.loadDefaultHotSearches();
						}
					})
					.catch(err => {
						console.error('获取热门搜索词失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						this.loadDefaultHotSearches();
					});
			},

			// 加载默认热门搜索词
			loadDefaultHotSearches() {
				console.log('加载默认热门搜索词');
				this.hotSearches = [
					'山西老陈醋', 
					'晋祠文创', 
					'手工剪纸', 
					'平遥牛肉', 
					'太谷饼', 
					'黄酒', 
					'民间工艺', 
					'木雕', 
					'铜器'
				];
			},
		}
	}
</script>

<style lang="scss">
	.search-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		position: relative;

		.search-header {
			position: fixed;
			left: 0;
			right: 0;
			z-index: 100;
			height: 88rpx;
			background: #fff;
			display: flex;
			align-items: center;
			padding: 0 30rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);

			.search-box {
				flex: 1;
				height: 72rpx;
				background-color: #f5f6fa;
				border-radius: 36rpx;
				display: flex;
				align-items: center;
				padding: 0 20rpx;
				box-shadow: inset 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
				border: 1rpx solid rgba(33, 150, 243, 0.1);

				uni-icons {
					margin-right: 10rpx;
				}

				input {
					flex: 1;
					height: 72rpx;
					font-size: 28rpx;
					color: #333;
					caret-color: #2196F3;
					
					&::placeholder {
						color: #9E9E9E;
					}
				}
			}

			.cancel-btn {
				padding: 20rpx;
				margin-left: 20rpx;
				font-size: 28rpx;
				color: #2196F3;
				font-weight: bold;
			}
		}

		.section-title {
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
			
			text {
				font-size: 30rpx;
				color: #212121;
				font-weight: bold;
			}
		}

		.search-content {
			position: relative;
			width: 100%;
			padding-top: 20rpx;
		}

		.history-section,
		.recommend-section {
			padding: 24rpx;
			background-color: #fff;
			border-radius: 12rpx;
			margin: 10rpx 20rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);

			.section-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-bottom: 16rpx;
				padding-bottom: 16rpx;
				border-bottom: 1px solid #f0f0f0;
				}
			}

			.history-list {
				display: flex;
				flex-wrap: wrap;

				.history-item {
					display: flex;
					align-items: center;
				background-color: rgba(33, 150, 243, 0.05);
					padding: 12rpx 24rpx;
					border-radius: 28rpx;
					margin: 10rpx;
				transition: all 0.3s;
				animation: fadeInRight 0.5s ease forwards;
				border: 1rpx solid rgba(33, 150, 243, 0.2);
				
				&:active {
					background-color: rgba(33, 150, 243, 0.1);
					transform: scale(0.98);
				}

					uni-icons {
						margin-right: 8rpx;
					}

					text {
						font-size: 24rpx;
					color: #2196F3;
					}
			}
		}
		
		.recommend-list {
			.recommend-item {
				display: flex;
				align-items: center;
				padding: 20rpx 10rpx;
				border-bottom: 1px solid #f0f0f0;
				transition: all 0.3s ease;
				
				&:last-child {
					border-bottom: none;
				}
				
				&:active {
					background-color: rgba(33, 150, 243, 0.05);
				}
				
				&.hot-item .rank-num {
					background: linear-gradient(135deg, #FF9800, #F57C00);
					color: #fff;
					box-shadow: 0 2rpx 8rpx rgba(255, 152, 0, 0.3);
				}
				
				.rank-num {
					width: 40rpx;
					height: 40rpx;
					border-radius: 20rpx;
					display: flex;
					justify-content: center;
					align-items: center;
					font-size: 24rpx;
					background-color: #f0f0f0;
					color: #616161;
					margin-right: 20rpx;
				}
				
				.keyword {
					flex: 1;
					font-size: 28rpx;
					color: #212121;
				}
				
				.hot-label {
					padding: 4rpx 12rpx;
					background: linear-gradient(135deg, #FF9800, #F57C00);
					color: #fff;
					font-size: 20rpx;
					border-radius: 20rpx;
					box-shadow: 0 2rpx 8rpx rgba(255, 152, 0, 0.3);
				}
			}
		}
		
		.suggestion-section {
			background-color: #fff;
			border-radius: 12rpx;
			margin: 0 20rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
			overflow: hidden;
			
			.suggestion-item {
				display: flex;
				align-items: center;
				padding: 30rpx;
				border-bottom: 1px solid #f0f0f0;
				transition: all 0.3s ease;
				
				&:last-child {
					border-bottom: none;
				}
				
				&:active {
					background-color: rgba(33, 150, 243, 0.05);
				}
				
				uni-icons {
					margin-right: 20rpx;
				}
				
				text {
					font-size: 28rpx;
					color: #212121;
				}
			}
		}

		.search-results {
			position: absolute;
			left: 0;
			right: 0;
			background-color: #f5f6fa;

			.back-to-search {
				position: sticky;
				top: 10rpx;
				left: 20rpx;
				display: flex;
				align-items: center;
				padding: 10rpx 20rpx;
				background-color: #fff;
				border-radius: 28rpx;
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
				z-index: 10;
				margin-bottom: 20rpx;
				width: fit-content;
				border: 1rpx solid rgba(33, 150, 243, 0.2);
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.95);
					background-color: rgba(33, 150, 243, 0.05);
				}

				uni-icons {
					margin-right: 10rpx;
				}

				text {
					font-size: 28rpx;
					color: #2196F3;
				}
			}

			.result-list {
				padding: 0 20rpx 20rpx;
				margin-top: 0;

				.product-item {
					display: flex;
					background-color: #fff;
					border-radius: 12rpx;
					margin-bottom: 20rpx;
					overflow: hidden;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
					transition: all 0.3s ease;
					
					&:active {
						transform: translateY(-2rpx);
						box-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.08);
					}

					image {
						width: 200rpx;
						height: 200rpx;
						object-fit: cover;
					}

					.product-info {
						flex: 1;
						padding: 20rpx;

						.product-name {
							font-size: 28rpx;
							font-weight: 600;
							color: #212121;
							margin-bottom: 10rpx;
						}

						.product-desc {
							font-size: 24rpx;
							color: #616161;
							margin-bottom: 20rpx;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 2;
							overflow: hidden;
							line-height: 1.5;
						}

						.product-price {
							display: flex;
							align-items: center;
							justify-content: space-between;

							.price {
								font-size: 32rpx;
								color: #FF9800;
								font-weight: bold;
							}

							.sales {
								font-size: 24rpx;
								color: #9E9E9E;
								background: rgba(0, 0, 0, 0.03);
								padding: 4rpx 16rpx;
								border-radius: 20rpx;
							}
						}
					}
				}
			}

			.loading-more,
			.no-more {
				text-align: center;
				padding: 30rpx;
				color: #9E9E9E;
				font-size: 26rpx;

				.uni-icons {
					margin-right: 10rpx;
				}
				}
			}

			.empty-result {
				display: flex;
				flex-direction: column;
				align-items: center;
			padding: 40rpx 0;
			position: absolute;
			left: 0;
			right: 0;
			position: relative;

				image {
				width: 240rpx;
				height: 240rpx;
					margin-bottom: 20rpx;
				}

				text {
					font-size: 28rpx;
				color: #9E9E9E;
				margin-bottom: 40rpx;
			}
			
			.ocean-decoration {
				position: absolute;
				bottom: -100rpx;
				left: 0;
				right: 0;
				height: 120rpx;
				background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
				background-size: cover;
				opacity: 0.7;
				}
			}
	}
	
	/* 历史记录动画 */
	@keyframes fadeInRight {
		from {
			opacity: 0;
			transform: translateX(20px);
		}
		to {
			opacity: 1;
			transform: translateX(0);
		}
	}

	.empty-history {
		display: flex;
		justify-content: center;
		padding: 40rpx 0;
		
		text {
			font-size: 26rpx;
			color: #9E9E9E;
		}
	}
</style> 