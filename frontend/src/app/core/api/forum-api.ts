import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';

import { API_URL } from './api-url';
import { Api } from '../../api/generated/api';
import {
    deleteApiAdminForumForumDelete,
    deleteApiAdminForumTopicDelete,
    deleteApiForumPostDelete,
    deleteApiForumSubscriptionDelete,
    getApiForumForums,
    getApiForumSearch,
    getApiForumSubscriptions,
    getApiForumTopic,
    getApiForumTopics,
    patchApiAdminForumForumUpdate,
    patchApiAdminForumTopicUpdate,
    patchApiForumPostUpdate,
    postApiAdminForumForumCreate,
    postApiForumPostCreate,
    postApiForumTopicCreate,
    putApiAdminForumForumReorder,
    putApiForumSubscriptionCreate,
} from '../../api/generated/functions';
import {
    ForumAttachmentResponse,
    ForumListResponse,
    ForumPostCreateRequest,
    ForumPostResponse,
    ForumPostUpdateRequest,
    ForumResponse,
    ForumSaveRequest,
    ForumSearchResponse,
    ForumSubscriptionListResponse,
    ForumTopicCreateRequest,
    ForumTopicDetailResponse,
    ForumTopicListResponse,
    ForumTopicModerateRequest,
    ForumTopicSummary,
} from '../../api/generated/models';

export type ForumSearchSort = 'relevance' | 'newest' | 'oldest';
export type ForumPeriod = 'today' | 'week' | 'month' | 'year';

export const FORUM_MAX_ATTACHMENTS = 5;

@Injectable({ providedIn: 'root' })
export class ForumApi {
    private readonly api = inject(Api);
    private readonly http = inject(HttpClient);
    private readonly apiUrl = inject(API_URL);

    forums(): Promise<ForumListResponse> {
        return this.api.invoke(getApiForumForums, {});
    }

    topics(forumId: number, page = 1): Promise<ForumTopicListResponse> {
        return this.api.invoke(getApiForumTopics, { id: String(forumId), page });
    }

    topic(id: number, page = 1, post: number | null = null): Promise<ForumTopicDetailResponse> {
        return this.api.invoke(getApiForumTopic, { id: String(id), page, post });
    }

    async subscribe(topicId: number): Promise<void> {
        await this.api.invoke(putApiForumSubscriptionCreate, { id: String(topicId) });
    }

    async unsubscribe(topicId: number): Promise<void> {
        await this.api.invoke(deleteApiForumSubscriptionDelete, { id: String(topicId) });
    }

    subscriptions(page = 1): Promise<ForumSubscriptionListResponse> {
        return this.api.invoke(getApiForumSubscriptions, { page });
    }

    createTopic(body: ForumTopicCreateRequest): Promise<ForumTopicSummary> {
        return this.api.invoke(postApiForumTopicCreate, { body });
    }

    createPost(topicId: number, body: ForumPostCreateRequest): Promise<ForumPostResponse> {
        return this.api.invoke(postApiForumPostCreate, { id: String(topicId), body });
    }

    updatePost(id: number, body: ForumPostUpdateRequest): Promise<ForumPostResponse> {
        return this.api.invoke(patchApiForumPostUpdate, { id: String(id), body });
    }

    async deletePost(id: number): Promise<void> {
        await this.api.invoke(deleteApiForumPostDelete, { id: String(id) });
    }

    uploadAttachment(postId: number, source: File | string): Promise<ForumAttachmentResponse> {
        const data = new FormData();

        if ('string' === typeof source) {
            data.append('url', source);
        } else {
            data.append('file', source, source.name);
        }

        return firstValueFrom(this.http.post<ForumAttachmentResponse>(`${this.apiUrl}/forum/posts/${postId}/attachments`, data));
    }

    search(
        q: string,
        page = 1,
        sort: ForumSearchSort = 'relevance',
        user: string | null = null,
        forum: number | null = null,
        period: ForumPeriod | null = null,
    ): Promise<ForumSearchResponse> {
        return this.api.invoke(getApiForumSearch, {
            q: q.trim() || null,
            user: user?.trim() || null,
            forum,
            period,
            page,
            sort,
        });
    }

    adminCreateForum(body: ForumSaveRequest): Promise<ForumResponse> {
        return this.api.invoke(postApiAdminForumForumCreate, { body });
    }

    adminUpdateForum(id: number, body: ForumSaveRequest): Promise<ForumResponse> {
        return this.api.invoke(patchApiAdminForumForumUpdate, { id: String(id), body });
    }

    async adminDeleteForum(id: number): Promise<void> {
        await this.api.invoke(deleteApiAdminForumForumDelete, { id: String(id) });
    }

    async adminReorderForums(ids: number[]): Promise<void> {
        await this.api.invoke(putApiAdminForumForumReorder, { body: { ids } });
    }

    adminUpdateTopic(id: number, body: ForumTopicModerateRequest): Promise<ForumTopicSummary> {
        return this.api.invoke(patchApiAdminForumTopicUpdate, { id: String(id), body });
    }

    async adminDeleteTopic(id: number): Promise<void> {
        await this.api.invoke(deleteApiAdminForumTopicDelete, { id: String(id) });
    }
}
