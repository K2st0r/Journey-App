<template>
  <view class="chat-page">
    <view class="chat-toolbar">
      <text class="connection-status">{{ hasToken ? '日照 AI 传播助手' : '配置口令后即可使用' }}</text>
      <button class="text-button" :disabled="busy" @tap="toggleConnection">{{ showConnection ? '收起' : '连接' }}</button>
      <button class="text-button" :disabled="busy || !messages.length" @tap="clearConversation">新对话</button>
    </view>

    <view v-if="showConnection" class="connection-panel">
      <text class="panel-title">测试连接</text>
      <text class="panel-note">填写服务器 APP_ACCESS_TOKEN，只保存在本机。不要填写 DeepSeek 密钥。</text>
      <input v-model="tokenDraft" class="token-input" :password="true" :maxlength="4096" placeholder="粘贴测试访问口令" placeholder-class="input-placeholder" :adjust-position="false" />
      <text v-if="connectionError" class="error-text">{{ connectionError }}</text>
      <view class="connection-actions">
        <button class="text-button" @tap="forgetToken">清除口令</button>
        <button class="primary-button compact" @tap="saveConnection">保存连接</button>
      </view>
    </view>

    <scroll-view class="conversation" scroll-y :scroll-into-view="scrollTarget" :scroll-with-animation="false">
      <view v-if="!messages.length" class="welcome">
        <image src="/static/ai/xiaoyo.png" class="welcome-avatar" mode="aspectFit" />
        <text class="welcome-title">从日照的哪一站聊起？</text>
        <text class="welcome-description">了解海边的风景和文化，也一起把旅行想法写成文案。</text>
        <button v-for="item in suggestions" :key="item" class="suggestion" @tap="useSuggestion(item)">
          <text>{{ item }}</text><text class="suggestion-arrow">→</text>
        </button>
      </view>
      <view v-for="(message, index) in messages" :id="message.id" :key="message.id" class="message" :class="message.role">
        <text class="message-author">{{ message.role === 'user' ? '我' : '日照同行 · AI' }}</text>
        <view class="message-bubble"><text :selectable="true" class="message-text">{{ message.content }}</text></view>
        <view v-if="message.role === 'assistant'" class="message-footer">
          <text class="message-note">{{ message.truncated ? '已达本次回复长度上限，可发送“继续”' : 'AI 生成，信息请核实' }}</text>
          <button class="text-button" @tap="copyReply(message.content)">复制</button>
        </view>
        <view v-if="message.status === 'failed'" class="message-error">
          <text class="error-text">{{ message.error || '此条未完成，可重试或继续提问。' }}</text>
          <button v-if="index === messages.length - 1" class="text-button retry-button" :disabled="busy || cooldownSeconds > 0" @tap="retryLast">
            {{ cooldownSeconds > 0 ? cooldownSeconds + ' 秒后重试' : '重试' }}
          </button>
        </view>
      </view>
      <view v-if="busy" class="waiting"><text>正在整理回答…</text><button class="text-button" @tap="stopReply">停止等待</button></view>
      <view id="conversation-end" class="conversation-end" />
    </scroll-view>

    <view class="composer" :class="{ 'keyboard-open': keyboardOpen }">
      <text v-if="storageWarning" class="error-text">{{ storageWarning }}</text>
      <view class="input-row">
        <textarea v-model="draft" class="question-input" placeholder="问问日照，或说说你的旅行想法…" placeholder-class="input-placeholder"
          :maxlength="4000" :auto-height="false" :adjust-position="false" :show-confirm-bar="false" :cursor-spacing="12" confirm-type="send"
          @confirm="sendQuestion" @keyboardheightchange="onKeyboardChange" />
        <button class="primary-button send-button" :disabled="!canSend" @tap="sendQuestion">发送</button>
      </view>
      <view class="composer-footer"><text>AI 生成内容仅供参考</text><text>{{ draft.length }}/4000</text></view>
    </view>
  </view>
</template>

<script>
import { AI_TOKEN_KEY, AI_HISTORY_KEY, buildChatContext, validateAccessToken, requestAiReply, loadChatHistory, saveChatHistory } from '@/api/ai.js';

export default {
  data() {
    return {
      draft: '', messages: [], busy: false, hasToken: false, tokenDraft: '',
      showConnection: false, connectionError: '', storageWarning: '',
      scrollTarget: '', keyboardOpen: false, cooldownSeconds: 0,
      suggestions: ['第一次去日照，两天怎么玩？', '日照有哪些值得了解的非遗？', '帮我写一段日照看海的短视频文案']
    };
  },
  computed: {
    canSend() { return !this.busy && this.cooldownSeconds === 0 && !!this.draft.trim(); }
  },
  onLoad() {
    this._unloaded = false;
    this._sequence = 0;
    this.messages = loadChatHistory();
    try { this.hasToken = !!uni.getStorageSync(AI_TOKEN_KEY); } catch (_) { /* Show setup if storage is unavailable. */ }
    this.showConnection = !this.hasToken;
    this.scrollToBottom();
  },
  onUnload() {
    this._unloaded = true;
    if (this._request) this._request.abort();
    clearInterval(this._cooldownTimer);
  },
  methods: {
    toggleConnection() {
      if (this.busy) return;
      this.showConnection = !this.showConnection;
      this.tokenDraft = '';
      this.connectionError = '';
    },
    saveConnection() {
      if (this.busy) return;
      try {
        uni.setStorageSync(AI_TOKEN_KEY, validateAccessToken(this.tokenDraft));
        this.hasToken = true;
        this.tokenDraft = '';
        this.connectionError = '';
        this.showConnection = false;
        uni.hideKeyboard();
        uni.showToast({ title: '连接配置已保存', icon: 'none' });
      } catch (error) {
        this.connectionError = error.code === 'INVALID_TOKEN' ? error.message : '本机保存失败，请重试。';
      }
    },
    forgetToken() {
      if (this.busy) return;
      try {
        uni.removeStorageSync(AI_TOKEN_KEY);
        this.hasToken = false;
        this.tokenDraft = '';
        this.connectionError = '';
      } catch (_) { this.connectionError = '清除失败，请重试。'; }
    },
    useSuggestion(text) { this.draft = text; },
    persist() {
      try { saveChatHistory(this.messages); this.storageWarning = ''; }
      catch (_) { this.storageWarning = '本机记录保存失败，离开页面后可能丢失。'; }
    },
    scrollToBottom() {
      this.scrollTarget = '';
      this.$nextTick(() => { if (!this._unloaded) this.scrollTarget = 'conversation-end'; });
    },
    onKeyboardChange(event) {
      this.keyboardOpen = event.detail.height > 0;
      this.scrollToBottom();
    },
    startCooldown(seconds) {
      clearInterval(this._cooldownTimer);
      this._retryAt = Date.now() + seconds * 1000;
      this.cooldownSeconds = seconds;
      if (!seconds) return;
      this._cooldownTimer = setInterval(() => {
        this.cooldownSeconds = Math.max(0, Math.ceil((this._retryAt - Date.now()) / 1000));
        if (!this.cooldownSeconds) clearInterval(this._cooldownTimer);
      }, 1000);
    },
    async sendQuestion() {
      if (!this.canSend) return;
      await this.submit(this.draft.trim());
    },
    async retryLast() {
      const message = this.messages[this.messages.length - 1];
      if (this.busy || this.cooldownSeconds || !message || message.status !== 'failed') return;
      await this.submit(message.content, message);
    },
    async submit(question, retryMessage) {
      let token, context;
      try {
        token = validateAccessToken(uni.getStorageSync(AI_TOKEN_KEY));
        context = buildChatContext(this.messages, question);
      } catch (error) {
        if (error.code !== 'INVALID_INPUT') { this.showConnection = true; this.connectionError = error.message || '请配置测试访问口令。'; }
        else uni.showToast({ title: error.message, icon: 'none' });
        return;
      }
      const message = retryMessage || { id: `msg-${Date.now()}-${++this._sequence}`, role: 'user', content: question, status: 'pending', error: '' };
      if (!retryMessage) { this.messages.push(message); this.draft = ''; }
      message.status = 'pending';
      message.error = '';
      this.busy = true;
      this.persist();
      this.scrollToBottom();
      try {
        this._request = requestAiReply(context, token);
        const answer = await this._request.promise;
        if (this._unloaded) return;
        message.status = 'done';
        this.messages.push({ id: `msg-${Date.now()}-${++this._sequence}`, role: 'assistant', content: answer.content, status: 'done', truncated: answer.truncated });
      } catch (error) {
        if (this._unloaded) return;
        message.status = 'failed';
        message.error = error.message;
        if (error.code === 'UNAUTHORIZED') { this.showConnection = true; this.connectionError = error.message; }
        if (error.retryAfter) this.startCooldown(error.retryAfter);
      } finally {
        this._request = null;
        if (!this._unloaded) {
          this.busy = false;
          this.messages = this.messages.slice(-60);
          this.persist();
          this.scrollToBottom();
        }
      }
    },
    stopReply() { if (this._request) this._request.abort(); },
    clearConversation() {
      if (this.busy) return;
      uni.showModal({
        title: '开始新对话', content: '清除本机这段 AI 对话？连接配置会保留。', confirmText: '清除并开始',
        success: (result) => {
          if (!result.confirm || this._unloaded || this.busy) return;
          try { uni.removeStorageSync(AI_HISTORY_KEY); this.messages = []; this.storageWarning = ''; }
          catch (_) { uni.showToast({ title: '本机记录清除失败，请重试', icon: 'none' }); }
        }
      });
    },
    copyReply(content) { uni.setClipboardData({ data: content }); }
  }
};
</script>

<style scoped>
.chat-page { height: calc(100vh - var(--window-top, 0px) - var(--window-bottom, 0px)); display: flex; flex-direction: column; overflow: hidden; background: #f9fcff; color: #243b50; }
.chat-toolbar { display: flex; align-items: center; padding: 12rpx 24rpx; border-bottom: 1px solid #dce7ef; background: #fff; flex-shrink: 0; }
.connection-status { flex: 1; min-width: 0; font-size: 24rpx; color: #53697b; }
button { margin: 0; font-family: inherit; }
button::after { border: 0; }
.text-button { font-size: 24rpx; line-height: 44px; padding: 0 12rpx; background: transparent; color: #176cb0; flex-shrink: 0; }
.text-button[disabled] { color: #697b89; background: transparent; opacity: .65; }
.primary-button { background: #176cb0; color: #fff; border-radius: 16rpx; font-size: 28rpx; line-height: 44px; padding: 0 28rpx; }
.primary-button[disabled] { background: #dce7ef; color: #526778; }
.connection-panel { padding: 20rpx 32rpx; background: #eef6fc; flex-shrink: 0; }
.panel-title { display: block; font-size: 28rpx; font-weight: 600; }
.panel-note { display: block; font-size: 24rpx; line-height: 1.6; margin: 10rpx 0 18rpx; color: #526778; }
.token-input { height: 44px; padding: 0 20rpx; border: 1px solid #adbfce; background: #fff; border-radius: 12rpx; font-size: 26rpx; }
.input-placeholder { color: #62778a; }
.connection-actions { display: flex; align-items: center; justify-content: flex-end; margin-top: 12rpx; }
.compact { font-size: 26rpx; margin-left: 12rpx; }
.conversation { flex: 1; height: 0; min-height: 0; width: 100%; }
.welcome { padding: 48rpx 36rpx 32rpx; max-width: 650px; margin: 0 auto; }
.welcome-avatar { width: 108rpx; height: 108rpx; margin-bottom: 20rpx; }
.welcome-title { display: block; font-size: 38rpx; font-weight: 600; line-height: 1.4; }
.welcome-description { display: block; font-size: 28rpx; color: #53697b; line-height: 1.75; margin: 18rpx 0 36rpx; }
.suggestion { display: flex; align-items: center; justify-content: space-between; gap: 20rpx; text-align: left; background: #fff; padding: 22rpx 24rpx; border: 1px solid #dce7ef; border-radius: 16rpx; margin-bottom: 16rpx; line-height: 1.6; font-size: 27rpx; color: #243b50; }
.suggestion-arrow { color: #176cb0; }
.message { padding: 20rpx 32rpx 8rpx; max-width: 700px; margin: 0 auto; }
.message-author { display: block; font-size: 23rpx; color: #53697b; margin-bottom: 10rpx; }
.message-bubble { padding: 22rpx 26rpx; border-radius: 20rpx; background: #fff; border: 1px solid #dce7ef; }
.message-text { font-size: 30rpx; line-height: 1.85; white-space: pre-wrap; word-break: break-word; overflow-wrap: anywhere; }
.user .message-author { text-align: right; }
.user .message-bubble { background: #e8f2fb; border-color: #cbdff0; margin-left: 48rpx; }
.message-footer { display: flex; align-items: center; justify-content: space-between; gap: 12rpx; }
.message-note { font-size: 22rpx; color: #53697b; line-height: 1.6; }
.message-error { padding-top: 12rpx; }
.error-text { display: block; color: #a5332d; font-size: 24rpx; line-height: 1.6; }
.retry-button { text-align: left; padding-left: 0; }
.waiting { display: flex; align-items: center; justify-content: space-between; margin: 20rpx 32rpx; color: #53697b; font-size: 26rpx; }
.conversation-end { height: 24rpx; }
.composer { flex-shrink: 0; padding: 20rpx 24rpx 12rpx; padding-bottom: calc(12rpx + env(safe-area-inset-bottom)); background: #fff; border-top: 1px solid #dce7ef; }
.composer.keyboard-open { padding-bottom: 12rpx; }
.input-row { display: flex; align-items: flex-end; gap: 16rpx; }
.question-input { flex: 1; min-width: 0; width: 0; height: 88px; box-sizing: border-box; padding: 18rpx 20rpx; background: #f3f7fb; border: 1px solid #adbfce; border-radius: 16rpx; font-size: 28rpx; line-height: 1.6; color: #243b50; }
.send-button { flex-shrink: 0; }
.composer-footer { display: flex; justify-content: space-between; padding-top: 12rpx; font-size: 22rpx; color: #53697b; }
</style>
