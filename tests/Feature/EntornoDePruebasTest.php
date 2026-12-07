<?php

it('usa una base de datos de pruebas distinta de la de desarrollo', function () {
    expect(config('database.default'))->toBe('mongodb')
        ->and(config('database.connections.mongodb.database'))->toBe('pmbok_test');
});
