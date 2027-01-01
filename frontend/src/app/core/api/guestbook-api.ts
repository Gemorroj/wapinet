import { Injectable, inject } from '@angular/core';

import { Api } from '../../api/generated/api';
import {
    deleteApiGuestbookDelete,
    getApiGuestbookInsight,
    getApiGuestbookList,
    patchApiGuestbookUpdate,
    postApiGuestbookCreate,
} from '../../api/generated/functions';
import { GuestbookCreateRequest, GuestbookListResponse, GuestbookMessageResponse, GuestbookUpdateRequest, IpInsightResponse } from '../../api/generated/models';

@Injectable({ providedIn: 'root' })
export class GuestbookApi {
    private readonly api = inject(Api);

    list(page = 1, post: number | null = null): Promise<GuestbookListResponse> {
        return this.api.invoke(getApiGuestbookList, null === post ? { page } : { page, post });
    }

    create(body: GuestbookCreateRequest): Promise<GuestbookMessageResponse> {
        return this.api.invoke(postApiGuestbookCreate, { body });
    }

    insight(id: number): Promise<IpInsightResponse> {
        return this.api.invoke(getApiGuestbookInsight, { id: String(id) });
    }

    update(id: number, body: GuestbookUpdateRequest): Promise<GuestbookMessageResponse> {
        return this.api.invoke(patchApiGuestbookUpdate, { id: String(id), body });
    }

    async delete(id: number): Promise<void> {
        await this.api.invoke(deleteApiGuestbookDelete, { id: String(id) });
    }
}
