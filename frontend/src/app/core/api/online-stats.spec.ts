import { TestBed } from '@angular/core/testing';

import { OnlineApi } from './online-api';
import { OnlineStats } from './online-stats';

describe('OnlineStats', () => {
    let count: ReturnType<typeof vi.fn>;

    beforeEach(() => {
        count = vi.fn().mockResolvedValue({ count: 5 });

        TestBed.configureTestingModule({
            providers: [{ provide: OnlineApi, useValue: { count } }],
        });
    });

    it('loads the online count once and shares it', async () => {
        const service = TestBed.inject(OnlineStats);

        expect(service.value()).toBeNull();

        await Promise.all([service.load(), service.load()]);
        await service.load();

        expect(count).toHaveBeenCalledTimes(1);
        expect(service.value()).toBe(5);
    });

    it('refreshes the online count', async () => {
        count.mockResolvedValueOnce({ count: 5 }).mockResolvedValueOnce({ count: 7 });
        const service = TestBed.inject(OnlineStats);

        await service.load();
        expect(service.value()).toBe(5);

        await service.refresh();
        expect(service.value()).toBe(7);
        expect(count).toHaveBeenCalledTimes(2);
    });

    it('retries after a failed request', async () => {
        count.mockRejectedValueOnce(new Error('Network error')).mockResolvedValueOnce({ count: 9 });
        const service = TestBed.inject(OnlineStats);

        await service.load();
        expect(service.value()).toBeNull();

        await service.refresh();
        expect(service.value()).toBe(9);
    });
});
