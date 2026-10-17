<template>
	<view class="userinfo">
		<view class="list">
			<!-- 基本信息卡片 -->
			<view class="card">
				<view class="one" @click="updateAvatar">
					<view class="text">头像</view>
					<view class="right">
						<image :src="userInfo && userInfo.avatar ? getAvatarUrl(userInfo.avatar) : '/static/logo.png'" 
							mode="aspectFill" @click.stop="previewAvatar"></image>
						<text class="arrow">›</text>
					</view>
				</view>
				<view class="one" @click="handleUpdate('nickname')">
					<view class="text">昵称</view>
					<view class="right">
						<view class="value">{{ userInfo && userInfo.nickname ? userInfo.nickname : '未设置' }}</view>
						<text class="arrow">›</text>
					</view>
				</view>
				<view class="one">
					<view class="text">账号</view>
					<view class="right">
						<view class="value account-value">{{ userInfo && userInfo.username ? userInfo.username : (userInfo && userInfo.account ? userInfo.account : '未设置') }}</view>
						<view class="readonly-tag">不可修改</view>
					</view>
				</view>
				<view class="one" @click="handleUpdate('gender')">
					<view class="text">性别</view>
					<view class="right">
						<view class="value">{{ userInfo ? formatGender(userInfo.gender) : '未设置' }}</view>
						<text class="arrow">›</text>
					</view>
				</view>
				<view class="one" @click="handleUpdate('region')">
					<view class="text">地区</view>
					<view class="right">
						<view class="value">{{ userInfo && userInfo.region ? userInfo.region : '未设置' }}</view>
						<text class="arrow">›</text>
					</view>
				</view>
			</view>

			<!-- 账号安全卡片 -->
			<view class="card">
				<view class="card-title">账号安全</view>
				<view class="one" @click="handleUpdate('phone')">
					<view class="text">手机号</view>
					<view class="right">
						<view class="value">{{ formatPhone(userInfo && userInfo.phone ? userInfo.phone : '') }}</view>
						<text class="arrow">›</text>
					</view>
				</view>
				<view class="one" @click="handleUpdate('password')">
					<view class="text">密码</view>
					<view class="right">
						<view class="value">******</view>
						<text class="arrow">›</text>
					</view>
				</view>
			</view>

			<!-- 退出登录按钮 -->
			<view class="logout-btn" @click="handleLogout">退出登录</view>
		</view>
		
		<!-- 引入地区选择器组件 -->
		<region-picker 
			:visible="showRegionPicker" 
			:defaultRegion="userInfo && userInfo.region ? userInfo.region : ''" 
			@cancel="cancelRegionSelect" 
			@confirm="confirmRegionSelect"
		></region-picker>
		
		<!-- 自定义输入弹窗组件 -->
		<input-popup
			:show="showInputPopup"
			:title="popupTitle"
			:placeholder="popupPlaceholder"
			:type="popupType"
			:value="popupValue"
			:rules="popupRules"
			:showForgotPassword="showForgotPasswordLink"
			@confirm="handlePopupConfirm"
			@cancel="closeInputPopup"
			@forgot-password="handleForgotPasswordClick"
		></input-popup>
		
		<!-- 性别选择器组件 -->
		<gender-picker 
			:show="showGenderPicker" 
			:value="userInfo && userInfo.gender ? userInfo.gender : 0"
			@cancel="cancelGenderSelect" 
			@confirm="confirmGenderSelect"
		></gender-picker>

		<!-- 忘记密码弹窗 -->
		<view class="reset-password-popup" v-if="showResetPasswordPopup">
			<view class="popup-mask" @click="closeResetPasswordPopup"></view>
			<view class="popup-container">
				<view class="popup-header">
					<text class="popup-title">忘记密码</text>
					<view class="popup-close" @tap="closeResetPasswordPopup">
						<text class="icon-close">×</text>
					</view>
				</view>
				
				<view class="popup-content">
					<view class="username-display-box">
						<view class="username-label">用户名</view>
						<view class="username-value">
							<text class="username-text">{{ resetForm.username || '当前用户' }}</text>
							<view class="user-icon">
								<text class="user-icon-text">👤</text>
							</view>
						</view>
					</view>
					
					<view class="input-box">
						<input 
							class="popup-input"
							:type="showResetPasswordToggle ? 'text' : 'password'"
							placeholder="请输入新密码"
							:value="resetForm.new_password"
							@input="onResetPasswordInput"
						/>
						<view class="password-toggle" @tap="toggleResetPassword">
							<text class="eye-icon">{{ showResetPasswordToggle ? '👁️' : '🙈' }}</text>
						</view>
					</view>
					
					<view class="error-tips" v-if="resetErrorMsg">{{ resetErrorMsg }}</view>
				</view>
				
				<view class="popup-footer">
					<view class="popup-btn cancel-btn" @tap="closeResetPasswordPopup">取消</view>
					<view 
						class="popup-btn confirm-btn" 
						:class="{'btn-disabled': isResetLoading || !resetForm.new_password}"
						@tap="handleResetPasswordConfirm"
					>
						<text v-if="!isResetLoading">重置密码</text>
						<text v-else>重置中...</text>
					</view>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/user.js'
	import resetPasswordApi from '@/api/index.js'
	import RegionPicker from '@/components/region-picker/region-picker.vue'
	import InputPopup from '@/components/input-popup/input-popup.vue'
	import GenderPicker from '@/components/gender-picker/gender-picker.vue'
	
	export default {
		components: {
			RegionPicker,
			InputPopup,
			GenderPicker
		},
		data() {
			return {
				userInfo: null,
				loading: false,
				showRegionPicker: false,
				showGenderPicker: false,
				// 自定义弹窗相关状态
				showInputPopup: false,
				popupTitle: '',
				popupPlaceholder: '',
				popupType: 'text',
				popupValue: '',
				popupRules: {},
				popupCallback: null,
				showForgotPasswordLink: false,
				// 忘记密码相关状态
				showResetPasswordPopup: false,
				resetForm: {
					username: '',
					new_password: ''
				},
				resetUserVerified: false,
				showResetPasswordToggle: false,
				isResetLoading: false,
				resetErrorMsg: ''
			}
		},
		onLoad(options) {
			// 检查是否有特定操作请求
			if (options && options.action) {
				// 如果action是password，自动触发修改密码
				if (options.action === 'password') {
					// 延迟一下，确保组件完全加载
					setTimeout(() => {
						this.updatePassword();
					}, 300);
				}
				// 如果action是phone，自动触发修改手机号
				else if (options.action === 'phone') {
					// 延迟一下，确保组件完全加载
					setTimeout(() => {
						this.updatePhone();
					}, 300);
				}
			}
		},
		onShow() {
			// 先尝试从本地获取用户信息
			const localUserInfo = uni.getStorageSync('userInfo')
			if (localUserInfo) {
				try {
					const parsedUserInfo = JSON.parse(localUserInfo)
					
					// 确保性别字段格式正确
					if (parsedUserInfo.gender !== undefined && !parsedUserInfo.genderText) {
						console.log('本地缓存中没有genderText，需要创建')
						// 根据gender数值创建genderText
						const genderMap = {0: '保密', 1: '男', 2: '女'}
						parsedUserInfo.genderText = genderMap[parsedUserInfo.gender] || '未设置'
						console.log('为本地缓存创建的genderText:', parsedUserInfo.genderText)
						
						// 更新本地存储
						uni.setStorageSync('userInfo', JSON.stringify(parsedUserInfo))
					}
					
					this.userInfo = parsedUserInfo
				} catch (e) {
					console.error('解析本地用户信息失败:', e)
				}
			}
			// 然后从服务器获取最新信息
			this.getUserInfo()
		},
		methods: {
			// 获取用户信息
			getUserInfo() {
				if (this.loading) return
				this.loading = true

				const token = uni.getStorageSync('token')
				const localUserInfo = uni.getStorageSync('userInfo')
				console.log('当前token:', token)
				console.log('本地用户信息:', localUserInfo)
				
				if (!token) {
					this.loading = false
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					setTimeout(() => {
						uni.reLaunch({
							url: '/pages/login/login'
						})
					}, 1500)
					return
				}

				let userId = null
				if (localUserInfo) {
					try {
						const userInfoObj = JSON.parse(localUserInfo)
						userId = userInfoObj.id || userInfoObj.userId
						console.log('从本地存储获取到的userId:', userId)
					} catch (e) {
						console.error('解析本地用户信息失败:', e)
					}
				}

				if (!userId) {
					console.error('未找到用户ID')
					this.loading = false
					uni.showToast({
						title: '获取用户信息失败',
						icon: 'none'
					})
					setTimeout(() => {
						uni.reLaunch({
							url: '/pages/login/login'
						})
					}, 1500)
					return
				}

				// 打印请求前的状态
				console.log('开始请求用户信息...')
				
				api.getUserInfo(`?userId=${userId}`)
					.then(res => {
						console.log('getUserInfo响应:', res)
						this.loading = false
						
						if (!res) {
							throw new Error('响应数据为空')
						}
						
						if (res.code === 200 && res.data) {
							console.log('获取用户信息成功:', res.data)
							
							// 确保性别值正确格式化
							if (res.data.gender !== undefined) {
								// 记录原始性别值
								const originalGender = res.data.gender
								console.log('原始性别值:', originalGender)
								
								// 如果没有genderText字段，根据gender值创建
								if (!res.data.genderText) {
									console.log('API返回中没有genderText字段，需要手动转换')
									res.data.genderText = this.formatGender(res.data.gender)
									console.log('创建的genderText:', res.data.genderText)
								} else {
									console.log('API返回了genderText字段:', res.data.genderText)
								}
							} else {
								console.log('用户数据中没有性别信息')
							}
							
							this.userInfo = res.data
							
							// 保存到本地存储
							uni.setStorageSync('userInfo', JSON.stringify(res.data))
						} else if (res.code === 401) {
							console.log('token过期，需要重新登录')
							// token 过期
							uni.removeStorageSync('token')
							uni.removeStorageSync('userInfo')
							uni.showToast({
								title: '登录已过期，请重新登录',
								icon: 'none'
							})
							setTimeout(() => {
								uni.reLaunch({
									url: '/pages/login/login'
								})
							}, 1500)
						} else {
							console.error('获取用户信息失败:', res)
							throw new Error(res.msg || '获取用户信息失败')
						}
					})
					.catch(e => {
						console.error('捕获到错误:', e)
						this.loading = false
						
						// 检查是否是网络错误
						if (e.errMsg && e.errMsg.includes('request:fail')) {
							console.error('网络请求失败:', e.errMsg)
							uni.showToast({
								title: '网络连接失败，请检查网络',
								icon: 'none',
								duration: 2000
							})
							return
						}
						
						// 尝试使用本地缓存数据
						const localUserInfo = uni.getStorageSync('userInfo')
						console.log('尝试读取本地缓存:', localUserInfo)
						
						if (localUserInfo) {
							try {
								const parsedUserInfo = JSON.parse(localUserInfo)
								console.log('解析本地用户信息成功:', parsedUserInfo)
								this.userInfo = parsedUserInfo
								uni.showToast({
									title: '使用本地缓存数据',
									icon: 'none'
								})
							} catch (parseError) {
								console.error('解析本地用户信息失败:', parseError)
								uni.showToast({
									title: '获取用户信息失败',
									icon: 'none'
								})
							}
						} else {
							console.log('没有本地缓存数据')
							uni.showToast({
								title: e.message || '获取用户信息失败',
								icon: 'none',
								duration: 2000
							})
						}
					})
			},
			
			// 格式化性别显示
			formatGender(gender) {
				console.log('formatGender被调用，参数:', gender, '类型:', typeof gender)
				
				// 处理空值或未定义
				if (gender === null || gender === undefined) {
					console.log('性别为空，显示未设置')
					return '未设置'
				}
				
				// 1. 如果传入的是完整对象，尝试获取genderText
				if (typeof gender === 'object') {
					if (gender.genderText) {
						console.log('使用对象中的genderText:', gender.genderText)
						return gender.genderText
					}
					if (gender.gender !== undefined) {
						// 对象中有gender属性但没有genderText，递归调用本方法处理gender值
						console.log('对象中有gender但没有genderText，递归处理')
						return this.formatGender(gender.gender)
					}
				}
				
				// 2. 检查userInfo中是否有genderText
				if (this.userInfo && this.userInfo.genderText) {
					console.log('使用userInfo中的genderText:', this.userInfo.genderText)
					return this.userInfo.genderText
				}
				
				// 3. 处理已经是文本形式的性别
				if (typeof gender === 'string') {
					if (['男', '女', '保密'].includes(gender)) {
						console.log('性别已经是文本形式:', gender)
						return gender
					}
					
					// 尝试解析可能是数字字符串的值
					if (!isNaN(gender)) {
						gender = parseInt(gender)
						console.log('将数字字符串转为数字:', gender)
					}
				}
				
				// 4. 处理数字形式的性别
				let genderText = '未设置'
				switch (Number(gender)) {
					case 1:
						genderText = '男'
						break
					case 2:
						genderText = '女'
						break
					case 0:
						genderText = '保密'
						break
				}
				
				console.log('将数字', gender, '转换为文本:', genderText)
				
				// 5. 更新userInfo中的genderText（如果userInfo存在）
				if (this.userInfo && this.userInfo.gender === gender && !this.userInfo.genderText) {
					console.log('更新userInfo中的genderText为:', genderText)
					this.userInfo.genderText = genderText
					// 更新本地存储
					uni.setStorageSync('userInfo', JSON.stringify(this.userInfo))
				}
				
				return genderText
			},
			
			// 格式化手机号
			formatPhone(phone) {
				if (!phone) return '未绑定'
				return phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')
			},
			
			// 更新头像
			updateAvatar() {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}

				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					})
					return
				}

				// 打开操作菜单
				uni.showActionSheet({
					itemList: ['拍照', '从相册选择'],
					success: (res) => {
						// res.tapIndex: 0-拍照，1-相册选择
						if (res.tapIndex === 0) {
							// 使用相机拍照
							this.chooseImage('camera')
						} else if (res.tapIndex === 1) {
							// 从相册选择
							this.chooseImage('album')
						}
					}
				})
			},
			
			// 选择图片
			chooseImage(sourceType) {
				uni.chooseImage({
					count: 1, // 最多可以选择的图片张数
					sizeType: ['compressed'], // 压缩图
					sourceType: sourceType === 'camera' ? ['camera'] : ['album'], // 相册或相机
					success: (res) => {
						// 获取图片临时路径
						const tempFilePath = res.tempFilePaths[0]
						
						// 显示上传中提示
						uni.showLoading({
							title: '上传中...',
							mask: true
						})
						
						// 上传图片
						this.uploadAvatarImage(tempFilePath)
					},
					fail: (err) => {
						console.error('选择图片失败:', err)
						if (err.errMsg !== 'chooseImage:fail cancel') {
							uni.showToast({
								title: '选择图片失败',
								icon: 'none'
							})
						}
					}
				})
			},
			
			// 上传头像图片
			uploadAvatarImage(filePath) {
				const userId = this.userInfo.id
				
				// 调用上传API
				api.uploadAvatar(userId, filePath)
					.then(res => {
						uni.hideLoading()
						
						if (res.code === 200) {
							// 上传成功，更新用户头像
							console.log('头像上传成功:', res.data)
							
							// 更新本地用户信息
							this.userInfo.avatar = res.data
							
							// 更新本地存储
							uni.setStorageSync('userInfo', JSON.stringify(this.userInfo))
							
							uni.showToast({
								title: '头像更新成功',
								icon: 'success'
							})
						} else if (res.code === 401) {
							// token 过期处理
							uni.removeStorageSync('token')
							uni.removeStorageSync('userInfo')
							uni.showToast({
								title: '登录已过期，请重新登录',
								icon: 'none'
							})
							setTimeout(() => {
								uni.reLaunch({
									url: '/pages/login/login'
								})
							}, 1500)
						} else {
							uni.showToast({
								title: res.msg || '上传失败',
								icon: 'none'
							})
						}
					})
					.catch(err => {
						uni.hideLoading()
						console.error('上传头像失败:', err)
						uni.showToast({
							title: '上传头像失败，请重试',
							icon: 'none'
						})
					})
			},
			
			// 处理信息更新
			handleUpdate(type) {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}
				
				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					})
					return
				}
				
				// 根据不同类型的信息更新，处理不同的逻辑
				switch (type) {
					case 'nickname':
						// 修改昵称
						this.updateNickname()
						break
					case 'gender':
						// 选择性别
						this.selectGender()
						break
					case 'region':
						// 选择地区
						this.selectRegion()
						break
					case 'phone':
						// 修改手机号
						this.updatePhone()
						break
					case 'password':
						// 修改密码
						this.updatePassword()
						break
					default:
						uni.showToast({
							title: '功能正在开发，敬请期待',
							icon: 'none',
							duration: 2000
						})
				}
			},
			
			// 更新昵称
			updateNickname() {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}
				
				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					})
					return
				}
				
				// 打开自定义弹窗
				this.popupTitle = '修改昵称';
				this.popupPlaceholder = '请输入昵称';
				this.popupType = 'nickname';
				this.popupValue = this.userInfo.nickname || '';
				this.popupRules = {
					minLength: 2,
					maxLength: 20,
					validate: (value) => {
						if (/^\s+$/.test(value)) {
							return '昵称不能全为空格';
						}
						return true;
					}
				};
				this.popupCallback = this.handleNicknameUpdate;
				this.showInputPopup = true;
			},
			
			// 处理昵称更新
			handleNicknameUpdate(nickname) {
				// 显示加载中
				uni.showLoading({
					title: '更新中...'
				});
				
				// 调用更新API
				const userId = this.userInfo.id;
				const data = { nickname };
				
				api.updateUserProfile(userId, data).then(res => {
					uni.hideLoading();
					
					if (res.code === 200) {
						// 更新成功
						// 更新本地用户信息
						this.userInfo.nickname = nickname;
						
						// 更新本地存储
						uni.setStorageSync('userInfo', JSON.stringify(this.userInfo));
						
						uni.showToast({
							title: '昵称更新成功',
							icon: 'success'
						});
						
						this.closeInputPopup();
					} else if (res.code === 401) {
						// token过期
						uni.removeStorageSync('token');
						uni.removeStorageSync('userInfo');
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none'
						});
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							});
						}, 1500);
					} else {
						uni.showToast({
							title: res.msg || '更新失败',
							icon: 'none'
						});
					}
				}).catch(err => {
					uni.hideLoading();
					console.error('更新昵称失败:', err);
					uni.showToast({
						title: '更新失败，请重试',
						icon: 'none'
					});
				});
			},
			
			// 选择性别
			selectGender() {
				// 显示性别选择器
				this.showGenderPicker = true;
			},
			
			// 取消性别选择
			cancelGenderSelect() {
				this.showGenderPicker = false;
			},
			
			// 确认性别选择
			confirmGenderSelect(genderData) {
				console.log('已选择性别:', genderData);
				
				// 显示加载中
				uni.showLoading({
					title: '更新中...'
				});
				
				// 调用更新API
				const userId = this.userInfo.id;
				const data = { gender: genderData.gender };
				
				api.updateUserProfile(userId, data).then(res => {
					uni.hideLoading();
					
					if (res.code === 200) {
						// 更新成功
						// 更新本地用户信息，保存数值类型，便于接口处理
						this.userInfo.gender = genderData.gender;
						// 同时保存文本形式，确保前端显示正确
						this.userInfo.genderText = genderData.genderText;
						
						console.log('性别更新后的用户信息:', this.userInfo);
						
						// 更新本地存储
						uni.setStorageSync('userInfo', JSON.stringify(this.userInfo));
						
						uni.showToast({
							title: '性别更新成功',
							icon: 'success'
						});
					} else if (res.code === 401) {
						// token过期处理
						uni.removeStorageSync('token');
						uni.removeStorageSync('userInfo');
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none'
						});
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							});
						}, 1500);
					} else {
						uni.showToast({
							title: res.msg || '更新失败',
							icon: 'none'
						});
					}
				}).catch(err => {
					uni.hideLoading();
					console.error('更新性别失败:', err);
					uni.showToast({
						title: '更新失败，请重试',
						icon: 'none'
					});
				});
			},
			
			// 选择地区
			selectRegion() {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}
				
				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					})
					return
				}
				
				// 显示地区选择器
				this.showRegionPicker = true
			},
			
			// 取消地区选择
			cancelRegionSelect() {
				this.showRegionPicker = false
			},
			
			// 确认地区选择
			confirmRegionSelect(regionData) {
				console.log('已选择地区:', regionData)
				
				this.showRegionPicker = false
				
				// 显示加载中
				uni.showLoading({
					title: '更新中...'
				})
				
				// 调用更新API
				const userId = this.userInfo.id
				const data = { region: regionData.region }
				
				api.updateUserProfile(userId, data).then(res => {
					uni.hideLoading()
					
					if (res.code === 200) {
						// 更新成功
						// 更新本地用户信息
						this.userInfo.region = regionData.region
						
						// 更新本地存储
						uni.setStorageSync('userInfo', JSON.stringify(this.userInfo))
						
						uni.showToast({
							title: '地区更新成功',
							icon: 'success'
						})
					} else if (res.code === 401) {
						// token过期处理
						uni.removeStorageSync('token')
						uni.removeStorageSync('userInfo')
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none'
						})
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							})
						}, 1500)
					} else {
						uni.showToast({
							title: res.msg || '更新失败',
							icon: 'none'
						})
					}
				}).catch(err => {
					uni.hideLoading()
					console.error('更新地区失败:', err)
					uni.showToast({
						title: '更新失败，请重试',
						icon: 'none'
					})
				})
			},
			
			// 更新手机号
			updatePhone() {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}
				
				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					})
					return
				}
				
				// 打开自定义弹窗
				this.popupTitle = '修改手机号';
				this.popupPlaceholder = '请输入手机号';
				this.popupType = 'phone';
				this.popupValue = this.userInfo.phone || '';
				this.popupRules = {};
				this.popupCallback = this.handlePhoneUpdate;
				this.showInputPopup = true;
			},
			
			// 处理手机号更新
			handlePhoneUpdate(phone) {
				// 验证手机号格式
				if (!/^1[3-9]\d{9}$/.test(phone)) {
					return;
				}
				
				// 显示加载中
				uni.showLoading({
					title: '更新中...'
				});
				
				// 调用更新API
				const userId = this.userInfo.id;
				const data = { phone };
				
				api.updateUserProfile(userId, data).then(res => {
					uni.hideLoading();
					
					if (res.code === 200) {
						// 更新成功
						// 更新本地用户信息
						this.userInfo.phone = phone;
						
						// 更新本地存储
						uni.setStorageSync('userInfo', JSON.stringify(this.userInfo));
						
						uni.showToast({
							title: '手机号更新成功',
							icon: 'success'
						});
						
						this.closeInputPopup();
					} else if (res.code === 401) {
						// token过期
						uni.removeStorageSync('token');
						uni.removeStorageSync('userInfo');
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none'
						});
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							});
						}, 1500);
					} else {
						uni.showToast({
							title: res.msg || '更新失败',
							icon: 'none'
						});
					}
				}).catch(err => {
					uni.hideLoading();
					console.error('更新手机号失败:', err);
					uni.showToast({
						title: '更新失败，请重试',
						icon: 'none'
					});
				});
			},
			
			// 更新密码
			updatePassword() {
				const token = uni.getStorageSync('token')
				if (!token) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					})
					return
				}
				
				if (!this.userInfo || !this.userInfo.id) {
					uni.showToast({
						title: '用户信息获取失败',
						icon: 'none'
					})
					return
				}
				
				// 打开自定义弹窗（第一步：输入旧密码）
				this.popupTitle = '修改密码';
				this.popupPlaceholder = '请输入当前密码';
				this.popupType = 'password';
				this.popupValue = '';
				this.popupRules = {};
				this.showForgotPasswordLink = true; // 在第一步显示忘记密码链接
				this.popupCallback = (oldPassword) => {
					// 保存旧密码后进入第二步
					this.handlePasswordUpdateStep2(oldPassword);
				};
				this.showInputPopup = true;
			},
			
			// 密码修改第二步：输入新密码
			handlePasswordUpdateStep2(oldPassword) {
				// 关闭当前弹窗
				this.closeInputPopup();
				
				setTimeout(() => {
					// 打开新密码输入弹窗
					this.popupTitle = '设置新密码';
					this.popupPlaceholder = '请输入新密码';
					this.popupType = 'password';
					this.popupValue = '';
					this.popupRules = {
						minLength: 6
					};
					this.showForgotPasswordLink = false; // 不显示忘记密码链接
					this.popupCallback = (newPassword) => {
						// 保存新密码后进入第三步
						this.handlePasswordUpdateStep3(oldPassword, newPassword);
					};
					this.showInputPopup = true;
				}, 300);
			},
			
			// 密码修改第三步：确认新密码
			handlePasswordUpdateStep3(oldPassword, newPassword) {
				// 关闭当前弹窗
				this.closeInputPopup();
				
				setTimeout(() => {
					// 打开确认密码弹窗
					this.popupTitle = '确认新密码';
					this.popupPlaceholder = '请再次输入新密码';
					this.popupType = 'password';
					this.popupValue = '';
					this.popupRules = {
						validate: (value) => {
							if (value !== newPassword) {
								return '两次输入的密码不一致';
							}
							return true;
						}
					};
					this.showForgotPasswordLink = false; // 不显示忘记密码链接
					this.popupCallback = (confirmPassword) => {
						// 确认新密码后提交修改
						if (newPassword === confirmPassword) {
							this.submitPasswordChange({
								oldPassword,
								newPassword
							});
						}
					};
					this.showInputPopup = true;
				}, 300);
			},
			
			// 处理弹窗确认
			handlePopupConfirm(value) {
				if (this.popupCallback) {
					this.popupCallback(value);
				}
			},
			
			// 关闭输入弹窗
			closeInputPopup() {
				this.showInputPopup = false;
				this.popupCallback = null;
				this.showForgotPasswordLink = false;
			},
			
			// 提交密码修改
			submitPasswordChange(passwordForm) {
				// 关闭弹窗
				this.closeInputPopup();
				
				// 显示加载中
				uni.showLoading({
					title: '修改中...'
				});
				
				// 调用API
				api.changePassword({
					oldPassword: passwordForm.oldPassword,
					newPassword: passwordForm.newPassword
				}).then(res => {
					uni.hideLoading();
					
					if (res.code === 200) {
						// 修改成功
						uni.showToast({
							title: '密码修改成功，请重新登录',
							icon: 'success',
							duration: 2000
						});
						
						// 密码修改成功后，清除登录状态，引导用户重新登录
						setTimeout(() => {
							// 清除本地存储
							uni.removeStorageSync('token');
							uni.removeStorageSync('userInfo');
							
							// 跳转到登录页
							uni.reLaunch({
								url: '/pages/login/login'
							});
						}, 1500);
					} else if (res.code === 400) {
						// 旧密码错误等情况
						uni.showToast({
							title: res.msg || '原密码不正确',
							icon: 'none',
							duration: 2000
						});
					} else if (res.code === 401) {
						// token过期
						uni.removeStorageSync('token');
						uni.removeStorageSync('userInfo');
						uni.showToast({
							title: '登录已过期，请重新登录',
							icon: 'none',
							duration: 2000
						});
						setTimeout(() => {
							uni.reLaunch({
								url: '/pages/login/login'
							});
						}, 1500);
					} else {
						uni.showToast({
							title: res.msg || '修改失败',
							icon: 'none',
							duration: 2000
						});
					}
				}).catch(err => {
					uni.hideLoading();
					console.error('修改密码失败:', err);
					uni.showToast({
						title: '修改失败，请重试',
						icon: 'none',
						duration: 2000
					});
				});
			},
			
			// 退出登录
			handleLogout() {
				uni.showModal({
					title: '提示',
					content: '确定要退出登录吗？',
					success: (res) => {
						if (res.confirm) {
							uni.showLoading({
								title: '退出中...'
							})

							api.logout().then(res => {
								uni.hideLoading()
								if (res.code === 200) {
									// 清除本地存储
									uni.removeStorageSync('token')
									uni.removeStorageSync('userInfo')
									
									uni.showToast({
										title: '退出成功',
										icon: 'success'
									})
									
									// 延迟跳转
									setTimeout(() => {
										uni.reLaunch({
											url: '/pages/login/login'
										})
									}, 1500)
								} else {
									// 即使接口失败也清除本地存储
									uni.removeStorageSync('token')
									uni.removeStorageSync('userInfo')
									
									uni.showToast({
										title: '已退出登录',
										icon: 'success'
									})
									
									setTimeout(() => {
										uni.reLaunch({
											url: '/pages/login/login'
										})
									}, 1500)
								}
							}).catch(e => {
								uni.hideLoading()
								console.error('退出登录失败:', e)
								// 发生错误也清除本地存储
								uni.removeStorageSync('token')
								uni.removeStorageSync('userInfo')
								
								uni.showToast({
									title: '已退出登录',
									icon: 'success'
								})
								
								setTimeout(() => {
									uni.reLaunch({
										url: '/pages/login/login'
									})
								}, 1500)
							})
						}
					}
				})
			},
			
			// 预览头像
			previewAvatar() {
				// 只有当有头像时才预览
				if (this.userInfo && this.userInfo.avatar) {
					const avatarUrl = this.getAvatarUrl(this.userInfo.avatar);
					uni.previewImage({
						urls: [avatarUrl],
						current: avatarUrl
					});
				}
			},
			
			// 获取头像URL
			getAvatarUrl(avatar) {
				// 处理空值、undefined、null等情况
				if (!avatar || avatar === '' || avatar === 'null' || avatar === 'undefined') {
					console.log('头像为空，返回默认头像');
					return '/static/logo.png';
				}
				
				// 如果已经是默认头像路径，直接返回
				if (avatar === '/static/logo.png') {
					return avatar;
				}
				
				// 如果是本地static路径，直接返回
				if (avatar.startsWith('/static/')) {
					return avatar;
				}
				
				// 如果是完整的URL，直接返回
				if (avatar && (avatar.startsWith('http://') || avatar.startsWith('https://'))) {
					return avatar;
				}
				
				// 如果是相对路径且不是static路径，拼接基础URL
				if (avatar && avatar.startsWith('/')) {
					// 其他API相对路径才拼接基础URL
					const baseApiUrl = 'https://api.zwolno.icu'; 
					return baseApiUrl + avatar;
				}
				
				// 其他情况都返回默认头像
				console.log('头像格式不正确，返回默认头像:', avatar);
				return '/static/logo.png';
			},

			// 处理忘记密码点击
			handleForgotPasswordClick() {
				// 关闭当前弹窗
				this.closeInputPopup();
				
				// 延迟一下再打开忘记密码弹窗
				setTimeout(() => {
					this.openResetPasswordPopup();
				}, 100);
			},

			// 打开忘记密码弹窗
			openResetPasswordPopup() {
				// 预填用户名（如果有的话）
				if (this.userInfo && this.userInfo.username) {
					this.resetForm.username = this.userInfo.username;
				}
				
				// 自动验证用户名
				this.autoVerifyUsername();
				
				this.showResetPasswordPopup = true;
			},

			// 关闭忘记密码弹窗
			closeResetPasswordPopup() {
				this.showResetPasswordPopup = false;
				this.resetForm = {
					username: '',
					new_password: ''
				};
				this.resetUserVerified = false;
				this.showResetPasswordToggle = false;
				this.isResetLoading = false;
				this.resetErrorMsg = '';
			},

			// 处理新密码输入
			onResetPasswordInput(e) {
				this.resetForm.new_password = e.detail.value;
				this.resetErrorMsg = '';
			},

			// 切换密码显示
			toggleResetPassword() {
				this.showResetPasswordToggle = !this.showResetPasswordToggle;
			},

			// 处理忘记密码确认
			handleResetPasswordConfirm() {
				if (this.isResetLoading) return;
				
				// 直接重置密码（用户名已自动验证）
				this.submitResetPassword();
			},

			// 自动验证用户名
			autoVerifyUsername() {
				if (!this.resetForm.username) {
					this.resetErrorMsg = '用户信息获取失败';
					return;
				}

				// 调用API验证用户名
				resetPasswordApi.resetPassword.verifyUsername(this.resetForm.username)
					.then(res => {
						if (res && res.code === 200) {
							// 验证成功，标记为已验证
							this.resetUserVerified = true;
						} else {
							// 验证失败
							this.resetErrorMsg = res?.msg || '当前用户验证失败';
							// 如果验证失败，关闭弹窗
							setTimeout(() => {
								this.closeResetPasswordPopup();
							}, 2000);
						}
					})
					.catch(err => {
						console.error('验证用户名失败:', err);
						this.resetErrorMsg = '网络错误，请稍后重试';
						// 如果验证失败，关闭弹窗
						setTimeout(() => {
							this.closeResetPasswordPopup();
						}, 2000);
					});
			},

			// 验证用户名（保留原方法以备用）
			verifyResetUsername() {
				if (!this.resetForm.username) {
					this.resetErrorMsg = '请输入用户名';
					return;
				}

				this.isResetLoading = true;
				this.resetErrorMsg = '';

				// 调用API验证用户名
				resetPasswordApi.resetPassword.verifyUsername(this.resetForm.username)
					.then(res => {
						if (res && res.code === 200) {
							// 验证成功
							this.resetUserVerified = true;
							uni.showToast({
								title: '用户名验证成功',
								icon: 'success'
							});
						} else {
							// 验证失败
							this.resetErrorMsg = res?.msg || '用户名验证失败';
						}
					})
					.catch(err => {
						console.error('验证用户名失败:', err);
						this.resetErrorMsg = err.message || '网络错误，请稍后重试';
					})
					.finally(() => {
						this.isResetLoading = false;
					});
			},

			// 提交重置密码
			submitResetPassword() {
				if (!this.resetForm.new_password) {
					this.resetErrorMsg = '请输入新密码';
					return;
				}

				if (this.resetForm.new_password.length < 6) {
					this.resetErrorMsg = '密码长度不能少于6位';
					return;
				}

				this.isResetLoading = true;
				this.resetErrorMsg = '';

				// 调用API重置密码
				resetPasswordApi.resetPassword.resetPassword({
					username: this.resetForm.username,
					new_password: this.resetForm.new_password
				})
					.then(res => {
						if (res && res.code === 200) {
							// 重置成功
							uni.showToast({
								title: '密码重置成功，请重新登录',
								icon: 'success',
								duration: 2000
							});

							// 关闭弹窗
							this.closeResetPasswordPopup();

							// 密码重置成功后，清除登录状态，引导用户重新登录
							setTimeout(() => {
								// 清除本地存储
								uni.removeStorageSync('token');
								uni.removeStorageSync('userInfo');
								
								// 跳转到登录页
								uni.reLaunch({
									url: '/pages/login/login'
								});
							}, 1500);
						} else {
							// 重置失败
							this.resetErrorMsg = res?.msg || '密码重置失败';
						}
					})
					.catch(err => {
						console.error('重置密码失败:', err);
						this.resetErrorMsg = err.message || '网络错误，请稍后重试';
					})
					.finally(() => {
						this.isResetLoading = false;
					});
			}
		}
	}
</script>

<style lang="scss">
	.userinfo {
		background-color: #f5f6fa;
		min-height: 100vh;
		padding-bottom: 40rpx;

		.list {
			padding: 30rpx;

			.card {
				background: #FFFFFF;
				border-radius: 16rpx;
				margin-bottom: 30rpx;
				overflow: hidden;
				box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);

				.card-title {
					font-size: 28rpx;
					color: #999;
					padding: 24rpx 30rpx 12rpx;
					font-weight: 500;
				}

				.one {
					display: flex;
					height: 110rpx;
					justify-content: space-between;
					align-items: center;
					padding: 0 30rpx;
					position: relative;

					&::after {
						content: '';
						position: absolute;
						left: 30rpx;
						right: 30rpx;
						bottom: 0;
						height: 1rpx;
						background: #f5f5f5;
						transform: scaleY(0.5);
					}

					&:last-child::after {
						display: none;
					}

					&:active {
						background-color: #f9f9f9;
					}

					.text {
						font-size: 28rpx;
						color: #333;
						font-weight: 500;
					}

					.right {
						display: flex;
						align-items: center;

						image {
							width: 88rpx;
							height: 88rpx;
							border-radius: 50%;
							margin-right: 16rpx;
							background: #f5f5f5;
						}

						.value {
							font-size: 28rpx;
							color: #666;
							margin-right: 12rpx;
							
							&.account-value {
								color: #4a90e2;
								font-weight: 500;
							}
						}

						.readonly-tag {
							font-size: 20rpx;
							color: #999;
							background-color: #f5f5f5;
							padding: 2rpx 8rpx;
							border-radius: 4rpx;
							margin-right: 8rpx;
						}

						.arrow {
							font-size: 32rpx;
							color: #ccc;
							font-weight: 300;
						}
					}
				}
			}

			.logout-btn {
				margin: 60rpx auto 0;
				width: 90%;
				height: 90rpx;
				line-height: 90rpx;
				text-align: center;
				background: #FFFFFF;
				border-radius: 45rpx;
				color: #ff4d4f;
				font-size: 32rpx;
				font-weight: 500;
				box-shadow: 0 4rpx 16rpx rgba(0, 0, 0, 0.05);

				&:active {
					transform: scale(0.98);
					background: #fafafa;
				}
			}
		}

		/* 忘记密码弹窗样式 */
		.reset-password-popup {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			z-index: 999;
			display: flex;
			align-items: center;
			justify-content: center;

			.popup-mask {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: rgba(0, 0, 0, 0.5);
				z-index: -1;
			}

			.popup-container {
				width: 80%;
				background-color: #FFFFFF;
				border-radius: 16rpx;
				overflow: hidden;
				box-shadow: 0 4rpx 24rpx rgba(0, 0, 0, 0.15);
				animation: popup-in 0.3s ease-out;

				.popup-header {
					display: flex;
					justify-content: space-between;
					align-items: center;
					padding: 30rpx;
					border-bottom: 2rpx solid #f5f5f5;

					.popup-title {
						font-size: 32rpx;
						font-weight: 500;
						color: #333;
					}

					.popup-close {
						width: 60rpx;
						height: 60rpx;
						display: flex;
						align-items: center;
						justify-content: center;

						.icon-close {
							font-size: 40rpx;
							color: #999;
							font-weight: 100;
						}
					}
				}

				.popup-content {
					padding: 30rpx;

					.username-display-box {
						padding: 25rpx 20rpx;
						margin-bottom: 30rpx;
						background-color: #f8f9fa;
						border-radius: 12rpx;
						border: 1px solid #e9ecef;

						.username-label {
							font-size: 24rpx;
							color: #666;
							margin-bottom: 10rpx;
							font-weight: 500;
						}

						.username-value {
							display: flex;
							align-items: center;
							justify-content: space-between;

							.username-text {
								font-size: 32rpx;
								color: #333;
								font-weight: 600;
								flex: 1;
							}

							.user-icon {
								width: 50rpx;
								height: 50rpx;
								display: flex;
								align-items: center;
								justify-content: center;
								background-color: #e3f2fd;
								border-radius: 50%;

								.user-icon-text {
									font-size: 28rpx;
									opacity: 0.8;
								}
							}
						}
					}

					.input-box {
						border-bottom: 2rpx solid #e0e0e0;
						padding: 20rpx 0;
						margin-bottom: 20rpx;
						position: relative;
						display: flex;
						align-items: center;

						.popup-input {
							font-size: 30rpx;
							width: 100%;
							height: 80rpx;
							color: #333;
							flex: 1;

							&:disabled {
								color: #999;
								background-color: #f5f5f5;
							}
						}

						.password-toggle {
							width: 60rpx;
							height: 60rpx;
							display: flex;
							align-items: center;
							justify-content: center;
							margin-left: 20rpx;

							.eye-icon {
								font-size: 32rpx;
								opacity: 0.7;
							}

							&:active {
								opacity: 0.5;
							}
						}
					}

					.error-tips {
						color: #ff4d4f;
						font-size: 24rpx;
						padding: 10rpx 0;
						min-height: 30rpx;
					}
				}

				.popup-footer {
					display: flex;
					border-top: 2rpx solid #f5f5f5;

					.popup-btn {
						flex: 1;
						height: 100rpx;
						line-height: 100rpx;
						text-align: center;
						font-size: 32rpx;

						&:active {
							background-color: #f9f9f9;
						}
					}

					.cancel-btn {
						color: #666;
						border-right: 2rpx solid #f5f5f5;
					}

					.confirm-btn {
						color: #ff6b6b;
						font-weight: 500;
					}

					.btn-disabled {
						color: #ccc;
					}
				}
			}
		}

		@keyframes popup-in {
			from {
				transform: translateY(30rpx);
				opacity: 0;
			}
			to {
				transform: translateY(0);
				opacity: 1;
			}
		}
	}
</style>