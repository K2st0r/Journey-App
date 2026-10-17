<template>
	<view class="search-container" @tap="closeDropdown">
		<!-- 搜索栏 -->
		<view class="search-header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<!-- 搜索类型选择器 -->
			<view class="search-type-dropdown" @tap.stop="toggleTypeDropdown">
				<text class="type-text">{{ getCurrentTypeLabel() }}</text>
				<uni-icons type="down" size="12" color="#1E88E5" :class="{ 'rotate': showTypeDropdown }"></uni-icons>
				
				<!-- 下拉菜单 -->
				<view class="dropdown-menu" v-if="showTypeDropdown" @tap.stop>
					<view class="dropdown-item" 
						  v-for="(type, index) in searchTypes" 
						  :key="index"
						  :class="{'active': currentType === type.value}"
						  @tap="selectTypeFromDropdown(type.value)">
						<view class="icon-box">
							<text class="type-icon">{{ type.icon }}</text>
						</view>
						<text class="type-label">{{ type.label }}</text>
						<uni-icons v-if="currentType === type.value" type="checkmarkempty" size="14" color="#1E88E5"></uni-icons>
					</view>
				</view>
			</view>
			
			<view class="search-box">
				<uni-icons type="search" size="18" color="#1E88E5"></uni-icons>
				<input type="text" v-model="searchText" :placeholder="searchPlaceholder" confirm-type="search" @confirm="onSearch" focus />
				<uni-icons v-if="searchText" type="clear" size="18" color="#1E88E5" @tap="clearSearch"></uni-icons>
			</view>
			
			<text class="cancel-btn" @tap="goBack">取消</text>
		</view>



		<!-- 搜索内容区域 -->
		<view class="search-content" :style="{ paddingTop: (statusBarHeight + 44) + 'px' }" v-if="!searchText">
			<!-- 搜索历史 -->
			<view class="history-section" v-if="searchHistory.length > 0 || showEmptyHistory">
				<view class="section-header">
					<view class="section-title">
						<text>搜索历史</text>
					</view>
					
					<!-- 非编辑模式：显示删除图标 -->
					<uni-icons v-if="!isEditingHistory && searchHistory.length > 0" type="trash" size="18" color="#1E88E5" @tap="enterEditMode"></uni-icons>
					
					<!-- 编辑模式：显示全部删除和完成按钮 -->
					<view v-if="isEditingHistory" class="edit-actions">
						<text class="clear-all-btn" @tap="clearAllHistory">全部删除</text>
						<view class="divider"></view>
						<text class="finish-btn" @tap="exitEditMode">完成</text>
					</view>
				</view>
				<view class="history-list" v-if="searchHistory.length > 0">
					<view class="history-item" v-for="(item, index) in searchHistory" :key="index" 
						@tap="isEditingHistory ? null : useHistoryItem(item)"
						:style="{ animationDelay: index * 0.05 + 's' }"
						:class="{ 'editing': isEditingHistory }">
						<uni-icons type="search" size="14" color="#1E88E5"></uni-icons>
						<text>{{ item.keyword }}</text>
						<view class="history-type">{{ getTypeLabel(item.type) }}</view>
						
						<!-- 编辑模式下的删除按钮 -->
						<view v-if="isEditingHistory" class="delete-btn" @tap.stop="deleteHistoryItem(index)">
							<uni-icons type="clear" size="12" color="#fff"></uni-icons>
						</view>
					</view>
				</view>
				<view class="empty-history" v-else>
					<text>暂无搜索历史</text>
				</view>
			</view>
			
			<!-- 热门搜索推荐 -->
			<view class="recommend-section" v-if="filteredHotSearches.length > 0">
				<view class="section-header">
					<view class="section-title">
						<text>热门搜索</text>
					</view>
				</view>
				<view class="recommend-list">
					<view class="recommend-item" v-for="(item, index) in filteredHotSearches" :key="index" 
						@tap="useHistoryItem(item)"
						:class="{'hot-item': index < 3}">
						<text class="rank-num">{{ index + 1 }}</text>
						<text class="keyword">{{ item.keyword }}</text>
						<view class="recommend-type">{{ getTypeLabel(item.type) }}</view>
						<text class="hot-label" v-if="index < 3">热门</text>
					</view>
				</view>
			</view>
			
			<!-- 搜索联想 -->
			<view class="suggestion-section" v-if="suggestions.length > 0">
				<view class="suggestion-item" v-for="(item, index) in suggestions" :key="index" @tap="useHistoryItem(item)">
					<uni-icons type="search" size="16" color="#1E88E5"></uni-icons>
					<text>{{ item.keyword }}</text>
					<view class="suggestion-type">{{ getTypeLabel(item.type) }}</view>
				</view>
			</view>
		</view>



		<!-- 搜索结果区域 -->
		<view v-if="searchText" class="search-container" 
			:style="{ height: `calc(100vh - ${statusBarHeight + 88}px)`, top: (statusBarHeight + 44) + 'px' }">
			
			<!-- 返回搜索按钮 -->
			<view class="back-to-search" @tap="clearSearch">
				<uni-icons type="back" size="14" color="#1E88E5"></uni-icons>
				<text>返回搜索</text>
			</view>
			
			<!-- 搜索结果列表 -->
			<scroll-view v-if="searchResults.length > 0" class="search-results" scroll-y="true" 
				style="height: calc(100% - 60rpx);"
				@scrolltolower="loadMore">
			
			<view class="result-list">
				<!-- 景点搜索结果 -->
				<template v-if="currentType === 'attractions'">
					<view class="attraction-item" 
						  v-for="(item, index) in searchResults" :key="`attraction-${item.id || index}-${currentType}`" @tap="goToAttractionDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
						<view class="attraction-info">
							<view class="attraction-name">{{ item.name }}</view>
							<view class="attraction-desc">{{ item.description }}</view>
							<view class="attraction-meta">
								<view class="rating">
									<uni-icons type="star-filled" size="12" color="#ff9900"></uni-icons>
									<text>{{ item.rating || '4.8' }}</text>
								</view>
								<view class="visits">
									<uni-icons type="eye" size="12" color="#666"></uni-icons>
									<text>{{ item.visitCount || '0' }}</text>
								</view>
							</view>
						</view>
					</view>
				</template>

				<!-- 文物搜索结果 -->
				<template v-else-if="currentType === 'heritage'">
					<view class="heritage-item" 
						  v-for="(item, index) in searchResults" :key="`heritage-${item.id || index}-${currentType}`" @tap="goToHeritageDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
						<view class="heritage-info">
							<view class="heritage-name">{{ item.name }}</view>
							<view class="heritage-desc">{{ item.description || item.intro || '暂无描述' }}</view>
							<view class="heritage-meta">
								<view class="dynasty">{{ item.period || item.dynasty || '未知朝代' }}</view>
								<view class="category">{{ item.category_name || item.category || '文物' }}</view>
							</view>
						</view>
					</view>
				</template>

				<!-- 活动搜索结果 -->
				<template v-else-if="currentType === 'activities'">
					<view class="activity-item" 
						  v-for="(item, index) in searchResults" :key="`activity-${item.id || index}-${currentType}`" @tap="goToActivityDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
						<view class="activity-info">
							<view class="activity-name">{{ item.title }}</view>
							<view class="activity-desc">{{ item.description }}</view>
							<view class="activity-meta">
								<view class="time">
									<uni-icons type="calendar" size="12" color="#1E88E5"></uni-icons>
									<text>{{ formatDate(item.startTime) }}</text>
								</view>
								<view class="status" :class="getActivityStatusClass(item.status)">
									{{ getActivityStatusText(item.status) }}
								</view>
							</view>
						</view>
					</view>
				</template>

				<!-- 门票搜索结果 -->
				<template v-else-if="currentType === 'tickets'">
					<view class="ticket-item no-image" 
						  v-for="(item, index) in searchResults" :key="`ticket-${item.id || index}-${currentType}`" @tap="goToTicketDetail(item.id)">
						<view class="ticket-info">
							<view class="ticket-name">{{ item.name }}</view>
							<view class="ticket-desc">{{ item.description }}</view>
							<view class="ticket-meta">
								<view class="price">
									<text class="currency">¥</text>
									<text class="amount">{{ item.price || '0' }}</text>
								</view>
								<view class="availability" :class="getTicketStatus(item) === 'available' ? 'available' : 'unavailable'">
									{{ getTicketStatus(item) === 'available' ? '可预订' : '暂停预订' }}
								</view>
							</view>
						</view>
					</view>
				</template>
			</view>

			<!-- 加载状态 -->
			<view class="loading-more" v-if="isLoading">
				<uni-icons type="spinner-cycle" size="20" color="#1E88E5"></uni-icons>
				<text>加载中...</text>
			</view>
			<view class="no-more" v-if="noMore">没有更多内容了</view>
		</scroll-view>
		
		<!-- 空结果提示 -->
		<view class="empty-result" v-if="searchResults.length === 0 && !isLoading">
			<uni-icons type="search" size="120" color="#cccccc"></uni-icons>
			<text>暂无相关{{ getTypeLabel(currentType) }}</text>
		</view>
		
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
				currentType: 'attractions', // 当前搜索类型
				searchHistory: [],
				searchResults: [],
				searchResultsCount: {}, // 各类型搜索结果数量
				page: 1,
				pageSize: 10,
				isLoading: false,
				noMore: false,
				baseURL: 'https://api.zwolno.icu',
				// 搜索历史编辑模式
				isEditingHistory: false,
				// 搜索类型
				searchTypes: [
					{
						value: 'attractions',
						label: '景点',
						icon: '🏛️',
						desc: '搜索各类景点和旅游地点'
					},
					{
						value: 'heritage',
						label: '文物',
						icon: '🏺',
						desc: '搜索历史文物和珍贵藏品'
					},
					{
						value: 'activities',
						label: '活动',
						icon: '🎭',
						desc: '搜索文化活动和展览信息'
					},
					{
						value: 'tickets',
						label: '门票',
						icon: '🎫',
						desc: '搜索门票和预订信息'
					}
				],
				// 热门搜索推荐
				hotSearches: [],
				// 是否显示空的历史记录区域
				showEmptyHistory: true,
				// 搜索联想
				suggestions: [],
				// 是否显示类型下拉菜单
				showTypeDropdown: false
			}
		},
		onLoad(options) {
			console.log('===== 综合搜索页面初始化 =====');
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			console.log('设备信息:', systemInfo);

			// 获取传入的搜索关键词
			if (options.keyword) {
				this.searchText = options.keyword;
				this.onSearch();
			}

			// 获取传入的搜索类型
			if (options.type && this.searchTypes.find(t => t.value === options.type)) {
				this.currentType = options.type;
			}

			// 加载搜索历史
			this.loadSearchHistory();
			
			// 加载热门搜索词
			this.loadHotSearches();
		},
		// 监听系统返回按钮
		onBackPress() {
			console.log('触发系统返回按钮');
			
			// 如果下拉菜单打开，先关闭下拉菜单
			if (this.showTypeDropdown) {
				this.showTypeDropdown = false;
				return true;
			}
			
			// 如果有搜索文本且有搜索结果，拦截返回事件，回到搜索初始页面
			if (this.searchText && (this.searchResults.length > 0 || this.suggestions.length > 0)) {
				console.log('拦截返回事件，清空搜索结果');
				this.clearSearch();
				return true;
			}
			
			// 否则执行默认返回行为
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
		computed: {
			// 根据当前搜索类型返回动态占位符文字
			searchPlaceholder() {
				const typeMap = {
					'attractions': '搜索景点',
					'heritage': '搜索文物',
					'activities': '搜索活动',
					'tickets': '搜索门票'
				};
				return typeMap[this.currentType] || '搜索景点、文物、活动、门票';
			},
			
			// 根据当前搜索类型过滤热门搜索词
			filteredHotSearches() {
				return this.hotSearches.filter(item => item.type === this.currentType);
			}
		},
		methods: {
			// 构建符合heritage表结构的API参数（从list.vue移植）
			buildHeritageApiParams(page = 1) {
				// 基础参数验证和构建
				const params = {};
				
				// 必需参数：page和page_size
				const pageNum = parseInt(page);
				const pageSizeNum = parseInt(this.pageSize);
				
				if (isNaN(pageNum) || pageNum < 1) {
					throw new Error(`无效的页码参数: ${page}`);
				}
				if (isNaN(pageSizeNum) || pageSizeNum < 1 || pageSizeNum > 50) {
					throw new Error(`无效的页面大小参数: ${this.pageSize}`);
				}
				
				params.page = pageNum;
				params.page_size = pageSizeNum;
				
				// 可选参数：keyword (用于搜索heritage表的name字段，varchar(100))
				if (this.searchText !== null && this.searchText !== undefined) {
					const keyword = String(this.searchText).trim();
					// 确保关键词长度符合数据库字段限制(varchar(100))
					if (keyword.length > 0 && keyword.length <= 100) {
						// 进一步清理keyword，只保留安全字符
						const safeKeyword = keyword
							.replace(/[%_\\]/g, '\\$&') // 转义SQL通配符
							.replace(/[^\u4e00-\u9fa5a-zA-Z0-9\s\-_.]/g, '') // 只保留中文、英文、数字、空格、连字符、下划线、点
							.trim();
						
						if (safeKeyword.length > 0) {
							params.keyword = safeKeyword;
						}
					}
				}
				
				console.log('heritage API参数:', params);
				return params;
			},

			// 获取当前类型标签
			getCurrentTypeLabel() {
				const typeObj = this.searchTypes.find(t => t.value === this.currentType);
				return typeObj ? typeObj.label : '景点';
			},

			// 切换类型下拉菜单显示状态
			toggleTypeDropdown() {
				this.showTypeDropdown = !this.showTypeDropdown;
			},

			// 关闭下拉菜单
			closeDropdown() {
				if (this.showTypeDropdown) {
					this.showTypeDropdown = false;
				}
			},

			// 从下拉菜单选择类型
			selectTypeFromDropdown(type) {
				this.currentType = type;
				this.showTypeDropdown = false; // 关闭下拉菜单
				console.log('选择搜索类型:', type);
				
				// 清空之前的搜索结果，避免key冲突
				this.searchResults = [];
				this.searchResultsCount = {};
				this.page = 1;
				this.noMore = false;
				
				// 如果有搜索文本，重新执行搜索
				if (this.searchText) {
					this.onSearch();
				}
			},



			// 获取类型标签
			getTypeLabel(type) {
				const typeObj = this.searchTypes.find(t => t.value === type);
				return typeObj ? typeObj.label : '未知';
			},

			// 更新搜索联想
			updateSuggestions(keyword) {
				console.log('更新搜索联想:', keyword);
				if (!keyword) return;
				
				// 模拟API调用获取搜索联想
				const relatedKeywords = this.getRelatedKeywords(keyword);
				this.suggestions = relatedKeywords;
			},
			
			// 获取相关关键词（模拟）
			getRelatedKeywords(keyword) {
				console.log('获取相关关键词:', keyword);
				const suggestions = [];
				
				// 根据当前搜索类型生成不同的联想词
				switch(this.currentType) {
					case 'attractions':
						const attractions = ['晋祠', '五台山', '平遥古城', '天龙山石窟', '悬空寺'];
						attractions.filter(item => item.includes(keyword)).forEach(item => {
							suggestions.push({ keyword: item, type: 'attractions' });
						});
						break;
					case 'heritage':
						const heritage = ['蛋壳黑陶镂空高柄杯', '釐伯鬲', '黑陶鬹', '刘思故居', '龟座凤形铜灯', '黑陶鼎', '黑陶壶', '岚山海上碑', '两城天后宫', '丁公石祠', '状元及第铜镜', '山东军区旧址', '黑陶', '青铜器', '石刻', '红色遗址', '古建筑'];
						heritage.filter(item => item.includes(keyword)).forEach(item => {
							suggestions.push({ keyword: item, type: 'heritage' });
						});
						break;
					case 'activities':
						const activities = ['史前文化陈列', '莒国古城传统表演', '岚山号子', '皮影戏', '吕剧', '渔民节', '农民画展', '红色文化展', '水族舞', '舞龙大会', '元宵节活动', '毕业生作品展', '传统表演', '民俗活动', '非遗体验'];
						activities.filter(item => item.includes(keyword)).forEach(item => {
							suggestions.push({ keyword: item, type: 'activities' });
						});
						break;
					case 'tickets':
						const tickets = ['刘家湾赶海园', '日照海滨国家森林公园', '大青山', '九仙山', '丁肇中祖居', '龙门崮', '石老山', '优惠票', '成人票', '儿童票'];
						tickets.filter(item => item.includes(keyword)).forEach(item => {
							suggestions.push({ keyword: item, type: 'tickets' });
						});
						break;
				}
				
				return suggestions.slice(0, 5);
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
				this.searchResultsCount = {};
				this.showTypeDropdown = false; // 关闭下拉菜单
				this.page = 1; // 重置页码
				this.noMore = false; // 重置加载状态
				this.isLoading = false; // 确保加载状态重置
				
				// 强制触发Vue响应式更新，确保界面状态正确
				this.$forceUpdate();
				
				// 清空搜索框后重新加载搜索历史
				this.loadSearchHistory();
			},

			// 加载搜索历史
			loadSearchHistory() {
				try {
					const history = uni.getStorageSync('comprehensiveSearchHistory');
					console.log('从本地存储读取历史:', history);
					this.searchHistory = history ? JSON.parse(history) : [];
					console.log('加载搜索历史完成:', this.searchHistory);
				} catch (e) {
					console.error('加载搜索历史失败:', e);
					this.searchHistory = [];
				}
			},

			// 保存搜索历史
			saveSearchHistory(keyword, type) {
				if (!keyword) return;
				
				let history = this.searchHistory;
				const historyItem = { keyword, type, timestamp: new Date().getTime() };
				
				// 移除已存在的相同关键词和类型
				history = history.filter(item => !(item.keyword === keyword && item.type === type));
				// 添加到开头
				history.unshift(historyItem);
				// 限制数量
				if (history.length > MAX_HISTORY) {
					history = history.slice(0, MAX_HISTORY);
				}
				
				this.searchHistory = history;
				// 保存到本地存储
				uni.setStorageSync('comprehensiveSearchHistory', JSON.stringify(history));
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
							uni.removeStorageSync('comprehensiveSearchHistory');
							console.log('清空搜索历史成功');
							this.showEmptyHistory = true;
						}
					}
				});
			},

			// 进入编辑模式
			enterEditMode() {
				console.log('进入编辑模式');
				this.isEditingHistory = true;
			},

			// 退出编辑模式
			exitEditMode() {
				console.log('退出编辑模式');
				this.isEditingHistory = false;
			},

			// 全部删除搜索历史
			clearAllHistory() {
				console.log('请求全部删除搜索历史');
				
				// 显示确认对话框
				uni.showModal({
					title: '确认删除',
					content: '确定要清空所有搜索历史吗？此操作不可恢复。',
					confirmText: '确定删除',
					cancelText: '取消',
					confirmColor: '#ff4757',
					success: (res) => {
						if (res.confirm) {
							console.log('用户确认删除所有搜索历史');
							this.searchHistory = [];
							uni.removeStorageSync('comprehensiveSearchHistory');
							this.showEmptyHistory = true;
							this.isEditingHistory = false;
							uni.showToast({
								title: '已清空搜索历史',
								icon: 'success',
								duration: 1500
							});
						} else if (res.cancel) {
							console.log('用户取消删除操作');
						}
					}
				});
			},

			// 删除单个搜索历史项
			deleteHistoryItem(index) {
				console.log('删除搜索历史项:', index);
				this.searchHistory.splice(index, 1);
				
				// 更新本地存储
				if (this.searchHistory.length > 0) {
					uni.setStorageSync('comprehensiveSearchHistory', JSON.stringify(this.searchHistory));
				} else {
					uni.removeStorageSync('comprehensiveSearchHistory');
					this.showEmptyHistory = true;
					this.isEditingHistory = false; // 删除完所有历史后自动退出编辑模式
				}
			},

			// 使用历史记录项
			useHistoryItem(item) {
				console.log('使用搜索项:', item);
				this.searchText = item.keyword;
				this.currentType = item.type;
				this.onSearch();
			},

			// 搜索
			onSearch() {
				if (!this.searchText.trim()) return;
				

				
				// 重置搜索状态，避免key冲突
				this.searchResults = [];
				this.searchResultsCount = {};
				this.page = 1;
				this.noMore = false;
				this.suggestions = [];
				this.isLoading = false;
				
				this.saveSearchHistory(this.searchText, this.currentType);
				this.loadSearchResults();
			},



			// 加载搜索结果
			async loadSearchResults() {
				if (this.isLoading) {
					console.log('已在加载中，跳过重复请求');
					return;
				}

				try {
					this.isLoading = true;
	
					
					let apiPromise;
					
					// 根据搜索类型调用不同的API
					switch(this.currentType) {
						case 'attractions':
							apiPromise = this.searchAttractions();
							break;
						case 'heritage':
							apiPromise = this.searchHeritage();
							break;
						case 'activities':
							apiPromise = this.searchActivities();
							break;
						case 'tickets':
							apiPromise = this.searchTickets();
							break;
						default:
							throw new Error('未知的搜索类型');
					}
					
					await apiPromise;
					
				} catch (error) {
					console.error('搜索失败:', error);
					
					// 设置空结果状态
					if (this.page === 1) {
						this.searchResults = [];
					}
					this.searchResultsCount[this.currentType] = 0;
					this.noMore = true;
					
					// 强制触发Vue响应式更新
					this.$forceUpdate();
					
					// 提示用户搜索失败
					uni.showToast({
						title: '搜索失败，请重试',
						icon: 'none',
						duration: 2000
					});
				} finally {
					this.isLoading = false;
				}
			},

			// 搜索景点
			async searchAttractions() {
				try {
					const res = await api.buildings.searchBuildings(this.searchText, {
						page: this.page,
						page_size: this.pageSize
					});
					
					if (res.code === 200 && res.data) {
						const list = res.data.buildings || [];
						const total = res.data.total || 0;
						const hasMore = this.page * this.pageSize < total;
						
						if (this.page === 1) {
							this.searchResults = list;
						} else {
							this.searchResults = [...this.searchResults, ...list];
						}
						
						this.searchResultsCount.attractions = total;
						this.noMore = !hasMore;
						
						// 强制触发Vue响应式更新
						this.$forceUpdate();
						
						console.log(`景点搜索成功: 找到${total}个结果，当前显示${this.searchResults.length}个`);
						
						if (hasMore) {
							this.page++;
						}
					} else {
						// API返回错误码，设置空结果
						if (this.page === 1) {
							this.searchResults = [];
						}
						this.searchResultsCount.attractions = 0;
						this.noMore = true;
						this.$forceUpdate();
						console.log('景点搜索返回错误，显示空结果');
					}
				} catch (error) {
					console.error('景点搜索API失败:', error.message || error);
					
					// 设置空结果状态，让用户知道搜索无结果
					if (this.page === 1) {
						this.searchResults = [];
					}
					this.searchResultsCount.attractions = 0;
					this.noMore = true;
					
					// 强制触发Vue响应式更新
					this.$forceUpdate();
					
					// 提示用户搜索无结果
					uni.showToast({
						title: '暂无相关景点',
						icon: 'none',
						duration: 2000
					});
				}
			},

			// 搜索文物
			async searchHeritage() {
				// 将params定义在方法级别作用域，确保catch块可以访问
				let params = {};
				
				try {
					// 使用与list.vue相同的参数构建方法
					params = this.buildHeritageApiParams(this.page);
					
					console.log('文物搜索API请求参数:', params);
					
					let res;
					try {
						res = await api.heritage.getHeritageList(params);
					} catch (apiError) {
						console.error('文物搜索API调用失败:', apiError.message || apiError);
						
						// 如果出现SQL参数错误或其他搜索相关错误，尝试备用方案
						const shouldUseFallback = (apiError.message && (
							apiError.message.includes('SQLSTATE[HY093]') ||
							apiError.message.includes('参数错误') ||
							apiError.message.includes('搜索失败') ||
							apiError.message.includes('Invalid parameter')
						)) || (apiError.code && apiError.code === 500);
						
						if (shouldUseFallback) {
							console.warn('使用备用搜索方案:', apiError.message || '未知错误');
							
							// 策略1: 如果有搜索关键词，尝试只传递基础参数
							if (params.keyword) {
								console.log('使用前端过滤方案');
								const fallbackParams = {
									page: params.page,
									page_size: Math.max(params.page_size, 50) // 获取更多数据以便前端过滤
								};
								res = await api.heritage.getHeritageList(fallbackParams);
								
								// 如果基础调用成功，在前端过滤结果
								if (res && res.data && res.data.heritages) {
									const originalKeyword = this.searchText.trim().toLowerCase();
									
									const filteredHeritages = res.data.heritages.filter(item => {
										if (!item.name) return false;
										const itemName = item.name.toLowerCase();
										return itemName.includes(originalKeyword) || 
											   itemName.indexOf(originalKeyword) !== -1;
									});
									
									res.data.heritages = filteredHeritages;
									
									// 调整分页信息
									if (res.data.pagination) {
										res.data.pagination.total = filteredHeritages.length;
										res.data.pagination.total_pages = Math.ceil(filteredHeritages.length / params.page_size);
									}
									
									console.log(`前端过滤完成: 从${res.data.heritages.length}条中找到${filteredHeritages.length}个匹配结果`);
								} else {
									console.error('备用方案API返回数据格式不正确:', res);
									throw new Error('备用方案失败：数据格式不正确');
								}
							} else {
								throw apiError; // 重新抛出原错误
							}
						} else {
							throw apiError; // 重新抛出原错误
						}
					}
					
					if (res.code === 200 || res.code === 0) {
						const heritages = res.data?.heritages || [];
						const pagination = res.data?.pagination || {};
						const total = pagination.total || heritages.length;
						
						// 处理文物数据（参考list.vue的处理逻辑）
						const processedHeritages = heritages.map(item => {
							// 处理图片URL
							const image = api.heritage.getImageUrl ? api.heritage.getImageUrl(item.image) : this.getImageUrl(item.image);
							
							return {
								...item,
								image: image,
								isFavorite: !!item.is_favorite, // 转换为布尔值
								isNew: !!item.is_new // 转换为布尔值
							};
						});
						
						const hasMore = this.page * this.pageSize < total;
						
						if (this.page === 1) {
							this.searchResults = processedHeritages;
						} else {
							this.searchResults = [...this.searchResults, ...processedHeritages];
						}
						
						this.searchResultsCount.heritage = total;
						this.noMore = !hasMore;
						
						// 强制触发Vue响应式更新（修复界面不刷新问题）
						this.$forceUpdate();
						
						console.log(`文物搜索成功: 找到${total}个结果，当前显示${this.searchResults.length}个`);
						
						if (hasMore) {
							this.page++;
						}
					} else {
						console.error('API返回错误代码:', res.code, '错误信息:', res.message);
						throw new Error(res.message || '获取文物列表失败');
					}
				} catch (error) {
					console.error('文物搜索API失败:', error);
					
					// 安全地记录参数信息，确保params存在
					try {
						if (params && typeof params === 'object') {
							console.error('请求参数详情:', JSON.stringify(params, null, 2));
							
							// 提供更详细的错误信息
							if (error.code === 500 && error.message && error.message.includes('SQLSTATE')) {
								console.error('数据库SQL错误，可能的原因：');
								console.error('- page类型:', typeof params.page, '值:', params.page);
								console.error('- page_size类型:', typeof params.page_size, '值:', params.page_size);
								if (params.keyword) {
									console.error('- keyword类型:', typeof params.keyword, '值:', params.keyword);
								}
							}
						} else {
							console.error('请求参数未定义或无效');
						}
					} catch (logError) {
						console.error('参数日志记录失败:', logError);
					}
					
					// 提供用户友好的错误信息
					if (error.code === 500 && error.message && error.message.includes('SQLSTATE')) {
						console.error('数据库查询错误，使用模拟数据');
						uni.showToast({
							title: '搜索遇到问题，显示示例数据',
							icon: 'none',
							duration: 2000
						});
					}
					
					// 设置空结果状态，让用户知道搜索无结果
					if (this.page === 1) {
						this.searchResults = [];
					}
					this.searchResultsCount.heritage = 0;
					this.noMore = true;
					
					// 强制触发Vue响应式更新
					this.$forceUpdate();
					
					// 提示用户搜索无结果
					uni.showToast({
						title: '暂无相关文物',
						icon: 'none',
						duration: 2000
					});
				}
			},

			// 搜索活动
			async searchActivities() {
				try {
					const res = await api.activities.searchActivities({
						keyword: this.searchText,
						page: this.page,
						page_size: this.pageSize
					});
					
					if (res.code === 200 && res.data) {
						const list = res.data.list || [];
						const total = res.data.total || 0;
						const hasMore = this.page * this.pageSize < total;
						
						if (this.page === 1) {
							this.searchResults = list;
						} else {
							this.searchResults = [...this.searchResults, ...list];
						}
						
						this.searchResultsCount.activities = total;
						this.noMore = !hasMore;
						
						// 强制触发Vue响应式更新
						this.$forceUpdate();
						
						console.log(`活动搜索成功: 找到${total}个结果，当前显示${this.searchResults.length}个`);
						
						if (hasMore) {
							this.page++;
						}
					} else {
						// API返回错误码，设置空结果
						if (this.page === 1) {
							this.searchResults = [];
						}
						this.searchResultsCount.activities = 0;
						this.noMore = true;
						this.$forceUpdate();
						console.log('活动搜索返回错误，显示空结果');
					}
				} catch (error) {
					console.error('活动搜索API失败:', error.message || error);
					
					// 设置空结果状态，让用户知道搜索无结果
					if (this.page === 1) {
						this.searchResults = [];
					}
					this.searchResultsCount.activities = 0;
					this.noMore = true;
					
					// 强制触发Vue响应式更新
					this.$forceUpdate();
					
					// 提示用户搜索无结果
					uni.showToast({
						title: '暂无相关活动',
						icon: 'none',
						duration: 2000
					});
				}
			},

			// 搜索门票
			async searchTickets() {
				try {
					const res = await api.tickets.searchTickets({
						keyword: this.searchText,
						page: this.page,
						page_size: this.pageSize
					});
					
					if (res.code === 200 && res.data) {
						const list = res.data.list || [];
						const total = res.data.total || 0;
						const hasMore = this.page * this.pageSize < total;
						
						if (this.page === 1) {
							this.searchResults = list;
						} else {
							this.searchResults = [...this.searchResults, ...list];
						}
						
						this.searchResultsCount.tickets = total;
						this.noMore = !hasMore;
						
						// 强制触发Vue响应式更新
						this.$forceUpdate();
						
						console.log(`门票搜索成功: 找到${total}个结果，当前显示${this.searchResults.length}个`);
						
						if (hasMore) {
							this.page++;
						}
					} else {
						// API返回错误码，设置空结果
						if (this.page === 1) {
							this.searchResults = [];
						}
						this.searchResultsCount.tickets = 0;
						this.noMore = true;
						this.$forceUpdate();
						console.log('门票搜索返回错误，显示空结果');
					}
				} catch (error) {
					console.error('门票搜索API失败:', error.message || error);
					
					// 设置空结果状态，让用户知道搜索无结果
					if (this.page === 1) {
						this.searchResults = [];
					}
					this.searchResultsCount.tickets = 0;
					this.noMore = true;
					
					// 强制触发Vue响应式更新
					this.$forceUpdate();
					
					// 提示用户搜索无结果
					uni.showToast({
						title: '暂无相关门票',
						icon: 'none',
						duration: 2000
					});
				}
			},

			// 生成模拟文物数据
			generateMockHeritage() {
				const heritageNames = ['蛋壳黑陶镂空高柄杯', '釐伯鬲', '黑陶鬹', '龟座凤形铜灯', '黑陶鼎'];
				const dynasties = ['新石器时代', '西周', '汉代', '明代', '清代'];
				const categories = ['黑陶器', '青铜器', '石刻碑记', '古建筑遗址', '红色文物'];
				
				return Array.from({ length: this.pageSize }, (_, i) => ({
					id: (this.page - 1) * this.pageSize + i + 1,
					name: `${this.searchText}相关${heritageNames[i % heritageNames.length]}`,
					description: `这是与"${this.searchText}"相关的${dynasties[i % dynasties.length]}珍贵文物`,
					dynasty: dynasties[i % dynasties.length],
					category: categories[i % categories.length],
					image: `/static/heritage/heritage-${(i % 5) + 1}.jpg`
				}));
			},

			// 生成模拟活动数据
			generateMockActivities() {
				const activityTypes = ['史前文化陈列', '莒国古城传统表演', '岚山号子', '皮影戏', '吕剧', '渔民节', '农民画展', '水族舞'];
				const statuses = [1, 2, 3]; // 1-报名中 2-进行中 3-已结束
				
				return Array.from({ length: this.pageSize }, (_, i) => ({
					id: (this.page - 1) * this.pageSize + i + 1,
					title: `${this.searchText}相关${activityTypes[i % activityTypes.length]}`,
					description: `这是与"${this.searchText}"相关的精彩活动`,
					startTime: new Date(Date.now() + (i - 2) * 24 * 60 * 60 * 1000).toISOString(),
					status: statuses[i % statuses.length],
					image: `/static/activities/activity-${(i % 5) + 1}.jpg`
				}));
			},

			// 生成模拟门票数据
			generateMockTickets() {
				const ticketTypes = ['成人票', '学生票', '儿童票', '团体票', '优惠票'];
				
				return Array.from({ length: this.pageSize }, (_, i) => ({
					id: (this.page - 1) * this.pageSize + i + 1,
					name: `${this.searchText}相关${ticketTypes[i % ticketTypes.length]}`,
					description: `${this.searchText}景点门票，价格优惠，欢迎预订`,
					price: Math.floor(Math.random() * 100) + 20,
					available: i % 3 !== 0, // 随机可用性
					image: `/static/tickets/ticket-${(i % 5) + 1}.jpg`
				}));
			},

			// 使用模拟数据（API请求失败时的备选方案）
			useMockData() {
				console.log('使用模拟搜索数据');
				let mockResults = [];
				
				switch(this.currentType) {
					case 'attractions':
						mockResults = this.generateMockAttractions();
						break;
					case 'heritage':
						mockResults = this.generateMockHeritage();
						break;
					case 'activities':
						mockResults = this.generateMockActivities();
						break;
					case 'tickets':
						mockResults = this.generateMockTickets();
						break;
				}

				if (this.page === 1) {
					this.searchResults = mockResults;
				} else {
					this.searchResults = [...this.searchResults, ...mockResults];
				}

				this.searchResultsCount[this.currentType] = mockResults.length + (this.page - 1) * this.pageSize;
				this.noMore = this.page >= 3;
				if (!this.noMore) {
					this.page++;
				}
			},

			// 生成模拟景点数据
			generateMockAttractions() {
				return Array.from({ length: this.pageSize }, (_, i) => ({
					id: (this.page - 1) * this.pageSize + i + 1,
					name: `${this.searchText}相关景点 ${i + 1}`,
					description: `这是与"${this.searchText}"相关的著名景点`,
					rating: (4.0 + Math.random()).toFixed(1),
					visitCount: Math.floor(Math.random() * 10000),
					image: `/static/attractions/attraction-${(i % 5) + 1}.jpg`
				}));
			},

			// 加载更多
			loadMore() {
				if (!this.isLoading && !this.noMore) {
					console.log('触发加载更多');
					this.loadSearchResults();
				}
			},

			// 跳转到景点详情
			goToAttractionDetail(id) {
				console.log('跳转到景点详情:', id);
				uni.navigateTo({
					url: `/pages/guide/detail?id=${id}`
				});
			},

			// 跳转到文物详情
			goToHeritageDetail(id) {
				console.log('跳转到文物详情:', id);
				uni.navigateTo({
					url: `/pages/index/heritage/heritage?id=${id}`
				});
			},

			// 跳转到活动详情
			goToActivityDetail(id) {
				console.log('跳转到活动详情:', id);
				uni.navigateTo({
					url: `/pages/culture/detail?id=${id}`
				});
			},

			// 跳转到门票详情
			goToTicketDetail(id) {
				console.log('跳转到门票详情:', id);
				uni.navigateTo({
					url: `/pages/index/booking/confirm?id=${id}`
				});
			},
			
			// 处理图片URL
			getImageUrl(image) {
				if (!image) {
					return '/static/default.png';
				}
				
				if (image.startsWith('http')) return image;
				if (image.startsWith('/static')) return image;
				return `${this.baseURL}${image}`;
			},

			// 格式化日期
			formatDate(dateStr) {
				if (!dateStr) return '';
				const date = new Date(dateStr);
				return `${date.getMonth() + 1}/${date.getDate()}`;
			},

			// 获取活动状态样式类
			getActivityStatusClass(status) {
				switch(status) {
					case 1: return 'status-registration';
					case 2: return 'status-ongoing';
					case 3: return 'status-ended';
					default: return '';
				}
			},

			// 获取活动状态文本
			getActivityStatusText(status) {
				switch(status) {
					case 1: return '报名中';
					case 2: return '进行中';
					case 3: return '已结束';
					default: return '未知';
				}
			},

			// 获取门票状态
			getTicketStatus(ticket) {
				// 根据门票的status字段判断，1表示在售，0表示停售
				if (!ticket) return 'unavailable';
				return (ticket.status === 1 || ticket.status === '1') ? 'available' : 'unavailable';
			},

			// 加载热门搜索词
			async loadHotSearches() {
				console.log('加载热门搜索词');
				
				try {
					// 获取景点和文物的高评分数据
					const [topAttractions, topHeritage] = await Promise.all([
						this.getTopAttractions(),
						this.getTopHeritage()
					]);
					
					// 合并所有热门搜索数据
					this.hotSearches = [
						...topAttractions,
						...topHeritage,
											// 活动热门搜索（基于真实活动数据）
					{ keyword: '史前文化陈列', type: 'activities' },
					{ keyword: '莒国古城传统表演', type: 'activities' },
					{ keyword: '岚山号子', type: 'activities' },
					{ keyword: '皮影戏', type: 'activities' },
					{ keyword: '吕剧', type: 'activities' },
					{ keyword: '渔民节', type: 'activities' },
						
						// 门票热门搜索（基于真实景点数据）
						{ keyword: '刘家湾赶海园', type: 'tickets' },
						{ keyword: '日照海滨国家森林公园', type: 'tickets' },
						{ keyword: '大青山', type: 'tickets' },
						{ keyword: '九仙山', type: 'tickets' },
						{ keyword: '优惠票', type: 'tickets' },
						{ keyword: '成人票', type: 'tickets' }
					];
					
					console.log('热门搜索数据加载完成:', this.hotSearches);
				} catch (error) {
					console.error('加载热门搜索数据失败:', error);
					// 使用默认数据
					this.useDefaultHotSearches();
				}
			},
			
			// 获取高评分景点
			async getTopAttractions() {
				try {
					console.log('获取高评分景点数据');
					const response = await api.buildings.getBuildingList({
						page: 1,
						page_size: 20 // 获取更多数据用于排序
					});
					
					console.log('景点API响应:', response);
					
					if (response && (response.code === 200 || response.code === 0) && response.data?.buildings) {
						let buildings = response.data.buildings;
						
						// 按评分排序（如果有评分字段）
						if (buildings[0] && ('rating' in buildings[0] || 'score' in buildings[0] || 'rate' in buildings[0])) {
							buildings = buildings.sort((a, b) => {
								const ratingA = a.rating || a.score || a.rate || 0;
								const ratingB = b.rating || b.score || b.rate || 0;
								return ratingB - ratingA; // 降序
							});
						}
						
						// 取前6个
						return buildings.slice(0, 6).map(item => ({
							keyword: item.name || item.title,
							type: 'attractions'
						}));
					}
				} catch (error) {
					console.error('获取高评分景点失败:', error);
				}
				
				// 返回默认景点数据
				return [
					{ keyword: '晋祠', type: 'attractions' },
					{ keyword: '平遥古城', type: 'attractions' },
					{ keyword: '五台山', type: 'attractions' },
					{ keyword: '乔家大院', type: 'attractions' },
					{ keyword: '天龙山石窟', type: 'attractions' },
					{ keyword: '悬空寺', type: 'attractions' }
				];
			},
			
			// 获取高评分文物
			async getTopHeritage() {
				console.log('获取高评分文物数据 - 使用精选文物列表');
				
				// 直接返回基于日照真实文物的精选热门搜索，按评分排序
				return [
					{ keyword: '蛋壳黑陶镂空高柄杯', type: 'heritage' },
					{ keyword: '釐伯鬲', type: 'heritage' },
					{ keyword: '黑陶鬹', type: 'heritage' },
					{ keyword: '刘思故居', type: 'heritage' },
					{ keyword: '龟座凤形铜灯', type: 'heritage' },
					{ keyword: '黑陶鼎', type: 'heritage' }
				];
			},
			
			// 使用默认热门搜索数据（备用）
			useDefaultHotSearches() {
				console.log('使用默认热门搜索数据');
				this.hotSearches = [
					// 景点热门搜索
					{ keyword: '晋祠', type: 'attractions' },
					{ keyword: '平遥古城', type: 'attractions' },
					{ keyword: '五台山', type: 'attractions' },
					{ keyword: '乔家大院', type: 'attractions' },
					{ keyword: '天龙山石窟', type: 'attractions' },
					{ keyword: '悬空寺', type: 'attractions' },
					
					// 文物热门搜索（基于日照真实文物数据 - 扩展版）
					{ keyword: '蛋壳黑陶镂空高柄杯', type: 'heritage' },
					{ keyword: '釐伯鬲', type: 'heritage' },
					{ keyword: '黑陶鬹', type: 'heritage' },
					{ keyword: '刘思故居', type: 'heritage' },
					{ keyword: '龟座凤形铜灯', type: 'heritage' },
					{ keyword: '黑陶鼎', type: 'heritage' },
					{ keyword: '黑陶壶', type: 'heritage' },
					{ keyword: '岚山海上碑', type: 'heritage' },
					{ keyword: '两城天后宫', type: 'heritage' },
					{ keyword: '丁公石祠', type: 'heritage' },
					{ keyword: '状元及第铜镜', type: 'heritage' },
					{ keyword: '山东军区旧址', type: 'heritage' },
					
					// 活动热门搜索（基于真实活动数据 - 扩展版）
					{ keyword: '史前文化陈列', type: 'activities' },
					{ keyword: '莒国古城传统表演', type: 'activities' },
					{ keyword: '岚山号子', type: 'activities' },
					{ keyword: '皮影戏', type: 'activities' },
					{ keyword: '吕剧', type: 'activities' },
					{ keyword: '渔民节', type: 'activities' },
					{ keyword: '农民画展', type: 'activities' },
					{ keyword: '红色文化展', type: 'activities' },
					{ keyword: '水族舞', type: 'activities' },
					{ keyword: '舞龙大会', type: 'activities' },
					{ keyword: '元宵节活动', type: 'activities' },
					{ keyword: '毕业生作品展', type: 'activities' },
					
					// 门票热门搜索（基于真实景点数据）
					{ keyword: '刘家湾赶海园', type: 'tickets' },
					{ keyword: '日照海滨国家森林公园', type: 'tickets' },
					{ keyword: '大青山', type: 'tickets' },
					{ keyword: '九仙山', type: 'tickets' },
					{ keyword: '丁肇中祖居', type: 'tickets' },
					{ keyword: '龙门崮', type: 'tickets' },
					{ keyword: '石老山', type: 'tickets' },
					{ keyword: '优惠票', type: 'tickets' },
					{ keyword: '成人票', type: 'tickets' },
					{ keyword: '套票', type: 'tickets' }
				];
			}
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

			.search-type-dropdown {
				position: relative;
				height: 64rpx;
				width: 95rpx;
				background: #f5f6fa;
				border-radius: 12rpx;
				display: flex;
				align-items: center;
				padding: 0 20rpx;
				margin-right: 16rpx;
				transition: all 0.3s ease;
				box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.08);
				border: 1rpx solid rgba(30, 136, 229, 0.1);
				flex-shrink: 0;
				
				&:active {
					background: rgba(30, 136, 229, 0.1);
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.12);
					transform: translateY(-1rpx);
				}

				.type-text {
					font-size: 26rpx;
					color: #1E88E5;
					font-weight: 500;
					margin-right: 8rpx;
					white-space: nowrap;
					overflow: hidden;
					text-overflow: ellipsis;
					flex: 1;
				}

				uni-icons {
					transition: transform 0.3s ease;
					
					&.rotate {
						transform: rotate(180deg);
					}
				}

				.dropdown-menu {
					position: absolute;
					top: 72rpx;
					left: 0;
					width: 200rpx;
					background: #fff;
					border-radius: 12rpx;
					box-shadow: 0 8rpx 24rpx rgba(0, 0, 0, 0.15);
					overflow: hidden;
					z-index: 200;
					animation: dropdownFadeIn 0.3s ease;

					.dropdown-item {
						display: flex;
						align-items: center;
						padding: 24rpx 20rpx;
						border-bottom: 1px solid #f0f0f0;
						transition: all 0.2s ease;

						&:last-child {
							border-bottom: none;
						}

						&:active {
							background: rgba(30, 136, 229, 0.05);
						}

						&.active {
							background: rgba(30, 136, 229, 0.08);
							
							.type-label {
								color: #1E88E5;
								font-weight: 600;
							}
						}

						.icon-box {
							width: 28rpx;
							height: 28rpx;
							display: flex;
							align-items: center;
							justify-content: center;
							margin-right: 12rpx;
							flex-shrink: 0;
							
							.type-icon {
								font-size: 22rpx;
							}
						}

						.type-label {
							flex: 1;
							font-size: 28rpx;
							color: #333;
						}
					}
				}
			}

			.search-box {
				flex: 1;
				height: 72rpx;
				background-color: #f5f6fa;
				border-radius: 36rpx;
				display: flex;
				align-items: center;
				padding: 0 20rpx;
				box-shadow: inset 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
				border: 1rpx solid rgba(30, 136, 229, 0.1);
				margin-right: 20rpx;
				min-width: 0;

				uni-icons {
					margin-right: 10rpx;
				}

				input {
					flex: 1;
					height: 72rpx;
					font-size: 28rpx;
					color: #333;
					caret-color: #1E88E5;
					
					&::placeholder {
						color: #9E9E9E;
					}
				}
			}

			.cancel-btn {
				padding: 20rpx;
				font-size: 28rpx;
				color: #1E88E5;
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
				background: linear-gradient(to bottom, #1E88E5, #00ACC1);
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
				
				.edit-actions {
					display: flex;
					align-items: center;
					
					.clear-all-btn {
						font-size: 26rpx;
						color: #FF4757;
						padding: 8rpx 16rpx;
						cursor: pointer;
						
						&:active {
							opacity: 0.7;
						}
					}
					
					.divider {
						width: 1rpx;
						height: 24rpx;
						background-color: #e0e0e0;
						margin: 0 16rpx;
					}
					
					.finish-btn {
						font-size: 26rpx;
						color: #1E88E5;
						padding: 8rpx 16rpx;
						cursor: pointer;
						
						&:active {
							opacity: 0.7;
						}
					}
				}
			}
		}

		.history-list {
			display: flex;
			flex-wrap: wrap;

			.history-item {
				display: flex;
				align-items: center;
				background-color: rgba(30, 136, 229, 0.05);
				padding: 12rpx 24rpx;
				border-radius: 28rpx;
				margin: 10rpx;
				transition: all 0.3s;
				animation: fadeInRight 0.5s ease forwards;
				border: 1rpx solid rgba(30, 136, 229, 0.2);
				
				&:active {
					background-color: rgba(30, 136, 229, 0.1);
					transform: scale(0.98);
				}

				uni-icons {
					margin-right: 8rpx;
				}

				text {
					font-size: 24rpx;
					color: #1E88E5;
					margin-right: 8rpx;
				}
				
				.history-type {
					font-size: 20rpx;
					color: #666;
					background: rgba(255, 255, 255, 0.8);
					padding: 2rpx 8rpx;
					border-radius: 10rpx;
				}
				
				/* 编辑模式样式 */
				&.editing {
					position: relative;
					overflow: hidden; /* 确保半圆删除按钮不超出边界 */
					
					&:active {
						background-color: rgba(30, 136, 229, 0.05);
						transform: none; /* 编辑模式下不缩放 */
					}
				}
				
				/* 删除按钮样式 - 半透明半圆形覆盖样式 */
				.delete-btn {
					position: absolute;
					right: 0;
					top: 0;
					bottom: 0;
					width: 50rpx;
					height: 100%;
					background: rgba(255, 71, 87, 0.7);
					border-radius: 0 28rpx 28rpx 0; /* 只有右侧圆角，形成半圆 */
					display: flex;
					align-items: center;
					justify-content: center;
					backdrop-filter: blur(5rpx);
					z-index: 10; /* 确保覆盖在历史项目上方 */
					
					&:active {
						background: rgba(255, 71, 87, 0.9);
						transform: scale(0.95);
					}
					
					&::before {
						content: '';
						position: absolute;
						left: -10rpx;
						top: 0;
						bottom: 0;
						width: 10rpx;
						background: linear-gradient(to right, transparent, rgba(255, 71, 87, 0.3));
					}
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
					background-color: rgba(30, 136, 229, 0.05);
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
					margin-right: 12rpx;
				}
				
				.recommend-type {
					font-size: 20rpx;
					color: #666;
					background: rgba(30, 136, 229, 0.1);
					padding: 4rpx 12rpx;
					border-radius: 12rpx;
					margin-right: 12rpx;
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
					background-color: rgba(30, 136, 229, 0.05);
				}
				
				uni-icons {
					margin-right: 20rpx;
				}
				
				text {
					font-size: 28rpx;
					color: #212121;
					flex: 1;
				}
				
				.suggestion-type {
					font-size: 20rpx;
					color: #666;
					background: rgba(30, 136, 229, 0.1);
					padding: 4rpx 12rpx;
					border-radius: 12rpx;
				}
			}
		}

		.search-container {
			position: absolute;
			left: 0;
			right: 0;
			background-color: #f5f6fa;

			.back-to-search {
				position: sticky;
				top: 0rpx;
				left: 20rpx;
				display: flex;
				align-items: center;
				margin-top: 20rpx;
				padding: 10rpx 20rpx;
				background-color: #fff;
				border-radius: 28rpx;
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
				z-index: 10;
				margin-bottom: 20rpx;
				width: fit-content;
				border: 1rpx solid rgba(30, 136, 229, 0.2);
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.95);
					background-color: rgba(30, 136, 229, 0.05);
				}

				uni-icons {
					margin-right: 10rpx;
				}

				text {
					font-size: 28rpx;
					color: #1E88E5;
				}
			}
		}

		.search-results {

			.result-list {
				padding: 0 20rpx 20rpx;
				margin-top: 0;
				width: 100%;
				box-sizing: border-box;
				overflow: hidden; // 防止内容溢出

				.attraction-item,
				.heritage-item,
				.activity-item,
				.ticket-item {
					display: flex;
					background-color: #fff;
					border-radius: 12rpx;
					margin-bottom: 20rpx;
					overflow: hidden;
					box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
					transition: all 0.3s ease;
					width: 100%;
					box-sizing: border-box;
					min-width: 0; // 确保flex子元素可以缩小
					
					&:active {
						transform: translateY(-2rpx);
						box-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.08);
					}

					image {
						width: 200rpx;
						height: 200rpx;
						object-fit: cover;
					}
					
					// 无图片的门票样式
					&.no-image {
						flex-direction: column;
						
						.ticket-info {
							width: 100%;
							padding: 30rpx;
							box-sizing: border-box; // 确保padding不会导致溢出
						}
						
						// 门票名称样式优化
						.ticket-name {
							word-wrap: break-word;
							word-break: break-all;
							white-space: normal;
							line-height: 1.4;
							max-width: 100%;
							overflow: hidden;
						}
						
						// 门票描述样式优化
						.ticket-desc {
							word-wrap: break-word;
							word-break: break-all;
							white-space: normal;
							line-height: 1.5;
							max-width: 100%;
						}
						
						// 价格和状态布局优化
						.ticket-meta {
							flex-wrap: wrap;
							gap: 10rpx;
							
							.price {
								flex-shrink: 0;
								margin-right: 20rpx;
							}
							
							.availability {
								flex-shrink: 0;
								white-space: nowrap;
							}
						}
					}

					.attraction-info,
					.heritage-info,
					.activity-info,
					.ticket-info {
						flex: 1;
						padding: 20rpx;
						min-width: 0; // 允许flex项目缩小
						overflow: hidden; // 防止内容溢出

						.attraction-name,
						.heritage-name,
						.activity-name,
						.ticket-name {
							font-size: 28rpx;
							font-weight: 600;
							color: #212121;
							margin-bottom: 10rpx;
							word-wrap: break-word;
							word-break: break-word;
							white-space: normal;
							line-height: 1.4;
						}

						.attraction-desc,
						.heritage-desc,
						.activity-desc,
						.ticket-desc {
							font-size: 24rpx;
							color: #616161;
							margin-bottom: 20rpx;
							display: -webkit-box;
							-webkit-box-orient: vertical;
							-webkit-line-clamp: 2;
							line-clamp: 2; /* 标准属性兼容性 */
							overflow: hidden;
							line-height: 1.5;
							word-wrap: break-word;
							word-break: break-word;
							white-space: normal;
						}

						.attraction-meta,
						.heritage-meta,
						.activity-meta,
						.ticket-meta {
							display: flex;
							align-items: center;
							justify-content: space-between;
							font-size: 24rpx;

							.rating,
							.visits {
								display: flex;
								align-items: center;
								
								text {
									margin-left: 6rpx;
								}
							}
							
							.rating {
								color: #ff9900;
								margin-right: 20rpx;
							}
							
							.visits {
								color: #666;
							}
							
							.dynasty,
							.category {
								background: rgba(30, 136, 229, 0.1);
								color: #1E88E5;
								padding: 4rpx 12rpx;
								border-radius: 12rpx;
								font-size: 20rpx;
							}
							
							.time {
								display: flex;
								align-items: center;
								color: #1E88E5;
								
								text {
									margin-left: 6rpx;
								}
							}
							
							.status {
								padding: 4rpx 12rpx;
								border-radius: 12rpx;
								font-size: 20rpx;
								
								&.status-registration {
									background: rgba(76, 175, 80, 0.1);
									color: #4CAF50;
								}
								
								&.status-ongoing {
									background: rgba(255, 152, 0, 0.1);
									color: #FF9800;
								}
								
								&.status-ended {
									background: rgba(158, 158, 158, 0.1);
									color: #9E9E9E;
								}
							}
							
							.price {
								.currency {
									font-size: 20rpx;
									color: #FF9800;
								}
								
								.amount {
									font-size: 28rpx;
									color: #FF9800;
									font-weight: bold;
								}
							}
							
							.availability {
								padding: 4rpx 12rpx;
								border-radius: 12rpx;
								font-size: 20rpx;
								
								&.available {
									background: rgba(76, 175, 80, 0.1);
									color: #4CAF50;
								}
								
								&.unavailable {
									background: rgba(244, 67, 54, 0.1);
									color: #F44336;
								}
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
			justify-content: center;
			padding: 80rpx 40rpx;
			min-height: 400rpx;

			uni-icons {
				margin-bottom: 30rpx;
				opacity: 0.6;
			}

			text {
				font-size: 32rpx;
				color: #9E9E9E;
				text-align: center;
				line-height: 1.5;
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

	/* 下拉菜单动画 */
	@keyframes dropdownFadeIn {
		from {
			opacity: 0;
			transform: translateY(-10rpx) scale(0.95);
		}
		to {
			opacity: 1;
			transform: translateY(0) scale(1);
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